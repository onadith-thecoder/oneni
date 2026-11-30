"""ONENI verification video checker.

Usage:  python check_video.py <video_path>
Prints ONE line of JSON. The result is advisory only: an admin always decides.
"""
import json
import sys

import cv2
import numpy as np

SAMPLES_PER_SECOND = 4      # we look at 4 frames per second, not every frame
MIN_SECONDS = 5
MAX_SECONDS = 30
MIN_FACE_RATIO = 0.70       # a face must be visible in 70% of the frames
MAX_CROWD_RATIO = 0.30      # 3 or more faces in over 30% of frames is suspicious
MIN_MOTION = 1.5            # average change between frames (a still picture is ~0)


def analyse(path):
    cap = cv2.VideoCapture(path)
    if not cap.isOpened():
        return {"passed": False, "reasons": ["The video could not be opened."]}

    fps = cap.get(cv2.CAP_PROP_FPS) or 0
    if fps <= 0 or fps > 120:      # browser recordings (webm) often have no fps info
        fps = 25.0
    step = max(1, int(round(fps / SAMPLES_PER_SECOND)))

    cascade = cv2.CascadeClassifier(
        cv2.data.haarcascades + "haarcascade_frontalface_default.xml"
    )

    index = sampled = with_face = crowded = 0
    last_ms = 0.0
    previous = None
    diffs = []

    while True:
        ok, frame = cap.read()
        if not ok:
            break
        ms = cap.get(cv2.CAP_PROP_POS_MSEC) or 0
        if ms > 0:
            last_ms = ms

        if index % step == 0:
            height, width = frame.shape[:2]
            small = cv2.resize(frame, (320, max(1, int(height * 320 / width))))
            gray = cv2.cvtColor(small, cv2.COLOR_BGR2GRAY)
            faces = cascade.detectMultiScale(gray, 1.1, 5, minSize=(40, 40))

            sampled += 1
            if len(faces) >= 1:
                with_face += 1
            if len(faces) >= 3:
                crowded += 1
            if previous is not None:
                diffs.append(float(np.mean(cv2.absdiff(gray, previous))))
            previous = gray

        index += 1
        if index > fps * MAX_SECONDS * 2:   # safety stop for very long files
            break

    cap.release()

    duration = last_ms / 1000 if last_ms > 0 else index / fps
    face_ratio = with_face / sampled if sampled else 0.0
    crowd_ratio = crowded / sampled if sampled else 0.0
    motion = float(np.mean(diffs)) if diffs else 0.0

    reasons = []
    if duration < MIN_SECONDS:
        reasons.append("The video is too short.")
    if duration > MAX_SECONDS:
        reasons.append("The video is too long.")
    if face_ratio < MIN_FACE_RATIO:
        reasons.append("A face was not visible for most of the video.")
    if crowd_ratio > MAX_CROWD_RATIO:
        reasons.append("Many faces were detected.")
    if motion < MIN_MOTION:
        reasons.append("There is almost no movement (a still picture?).")

    return {
        "passed": len(reasons) == 0,
        "duration_s": round(duration, 1),
        "frames_sampled": sampled,
        "face_ratio": round(face_ratio, 2),
        "crowd_ratio": round(crowd_ratio, 2),
        "motion": round(motion, 2),
        "reasons": reasons,
    }


if __name__ == "__main__":
    if len(sys.argv) != 2:
        print(json.dumps({"passed": False, "reasons": ["No video path given."]}))
        sys.exit(1)
    print(json.dumps(analyse(sys.argv[1])))