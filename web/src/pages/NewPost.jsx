import { Link, useNavigate, useParams } from 'react-router-dom'
import PostForm from '../components/posts/PostForm.jsx'
import Card from '../components/ui/Card.jsx'

export default function NewPost() {
  const { roomId } = useParams()
  const navigate = useNavigate()
  return (
    <div className="mx-auto max-w-2xl space-y-4">
      <Link to={`/app/rooms/${roomId}?tab=posts`} className="text-sm font-semibold text-teal-text underline">Back to the room</Link>
      <Card>
        <h1 className="text-2xl font-bold">Share a research post</h1>
        <p className="mt-1 text-sm text-slate">Add a title, a short description, up to 3 images and your abstract. Your supervisor and your room can read it.</p>
        <div className="mt-6">
          <PostForm
            url={`/rooms/${roomId}/posts`}
            isNew
            submitLabel="Publish post"
            onSaved={(data) => navigate(`/app/posts/${data.post.id}`, { state: { notice: 'Your post was shared.' } })}
            onCancel={() => navigate(`/app/rooms/${roomId}?tab=posts`)}
          />
        </div>
      </Card>
    </div>
  )
}
