import { useId, useState } from 'react'
import { Link } from 'react-router-dom'
import { formatDateTime, timeAgo } from '../../lib/time.js'
import { lookIndex } from '../../lib/avatar.js'
import Avatar from '../ui/Avatar.jsx'
import Icon from '../ui/Icon.jsx'
import IconButton from '../ui/IconButton.jsx'
import CommentPanel from './CommentPanel.jsx'
import ImageGallery from './ImageGallery.jsx'
import LikeButton from './LikeButton.jsx'
import ReportButton from './ReportButton.jsx'

// The look of one post, like a post on a social feed: who and when, a big title, the pictures,
// the text with "View more", then a footer of icons (heart, comments and, for some roles, more).
const bars = [
  'from-teal to-violet',
  'from-gold to-pink',
  'from-violet to-teal',
  'from-pink to-gold',
]

const chipTones = {
  teal: 'bg-teal/20 text-teal-text',
  violet: 'bg-violet/10 text-violet-text',
  gold: 'bg-gold/25 text-ink',
  pink: 'bg-pink/10 text-pink-text',
  slate: 'bg-slate/10 text-slate',
}

function Description({ text }) {
  const [open, setOpen] = useState(false)
  const long = text.length > 260 || text.split('\n').length > 4
  return (
    <div className="px-5 pt-3">
      <p className={`whitespace-pre-line break-words leading-relaxed ${!open && long ? 'line-clamp-4' : ''}`}>{text}</p>
      {long && (
        <button type="button" onClick={() => setOpen((o) => !o)} aria-expanded={open} className="mt-1 text-sm font-bold text-violet-text hover:underline">
          {open ? 'View less' : 'View more'}
        </button>
      )}
    </div>
  )
}

/*
  title, to          the title and where it links to (the full post page)
  author, subtitle   the name above the title; a short line next to the time
  date               the time shown next to the name
  chips              [{ text, tone }] small coloured labels
  note               a quote shown under the title
  description        the text; long text gets "View more"
  images             [{ id, url }]
  like               { postId, basePath, liked, count, isMine }
  comments           { postId, basePath, count, canComment, closedText }
  extras             [{ key, icon, label, panel: (close) => element }] icons for supervisors and industry experts only
  reportId           show the report flag for this post id (not for your own post)
*/
export default function SocialPostCard({ title, to, author, subtitle, date, chips = [], note, description, images = [], like, comments, extras = [], reportId, children }) {
  const uid = useId()
  const [open, setOpen] = useState(null)
  const [commentCount, setCommentCount] = useState(comments.count ?? 0)
  const toggle = (key) => setOpen((now) => (now === key ? null : key))
  const activeExtra = extras.find((e) => e.key === open)

  return (
    <article aria-labelledby={`${uid}-title`} className="overflow-hidden rounded-2xl bg-white shadow-md ring-1 ring-ink/5 transition duration-300 hover:-translate-y-0.5 hover:shadow-xl">
      <div className={`h-1.5 bg-gradient-to-r ${bars[lookIndex(author)]}`} aria-hidden="true" />

      <header className="flex items-center gap-3 px-5 pt-4">
        <Avatar name={author} />
        <div className="min-w-0 flex-1">
          <p className="truncate font-bold">{author}</p>
          <p className="truncate text-xs text-slate">
            {subtitle && <>{subtitle} · </>}
            <time dateTime={date} title={formatDateTime(date)}>{timeAgo(date)}</time>
          </p>
        </div>
      </header>

      <div className="px-5 pt-3">
        <h2 id={`${uid}-title`} className="text-xl font-extrabold leading-snug sm:text-2xl">
          <Link to={to} className="decoration-teal decoration-4 underline-offset-4 hover:text-violet-text hover:underline">{title}</Link>
        </h2>
        {chips.length > 0 && (
          <ul className="mt-2 flex flex-wrap gap-2" aria-label="Details">
            {chips.map((c) => (
              <li key={c.text} className={`rounded-full px-3 py-1 text-xs font-semibold ${chipTones[c.tone ?? 'slate']}`}>{c.text}</li>
            ))}
          </ul>
        )}
        {note && <p className="mt-3 rounded-xl border-l-4 border-gold bg-gold/10 px-3 py-2 text-sm italic">"{note}"</p>}
        {children}
      </div>

      {images.length > 0 && <div className="mt-3"><ImageGallery images={images} title={title} /></div>}
      {description && <Description text={description} />}

      <div className="mt-3 flex flex-wrap items-center gap-x-1 border-t border-slate/10 px-3 py-1.5">
        <LikeButton compact postId={like.postId} basePath={like.basePath} initialLiked={like.liked} initialCount={like.count} isMine={like.isMine} />
        <IconButton
          icon="comment"
          label="Comments"
          count={commentCount}
          aria-expanded={open === 'comments'}
          aria-controls={`${uid}-comments`}
          onClick={() => toggle('comments')}
          className={open === 'comments' ? 'bg-teal/20 text-teal-text' : 'text-slate hover:text-teal-text'}
        />
        {extras.map((e) => (
          <IconButton
            key={e.key}
            icon={e.icon}
            label={e.label}
            aria-expanded={open === e.key}
            onClick={() => toggle(e.key)}
            className={open === e.key ? 'bg-violet/10 text-violet-text' : 'text-slate hover:text-violet-text'}
          />
        ))}
        <span className="flex-1" />
        <Link to={to} aria-label="Open the full post" title="Open the full post" className="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full text-slate transition hover:bg-ink/5 hover:text-ink">
          <Icon name="open" />
        </Link>
        {reportId !== undefined && <ReportButton iconOnly targetType="post" targetId={reportId} label="Report this post" />}
      </div>

      {open === 'comments' && (
        <CommentPanel
          id={`${uid}-comments`}
          postId={comments.postId}
          basePath={comments.basePath}
          canComment={comments.canComment}
          closedText={comments.closedText}
          onAdded={() => setCommentCount((n) => n + 1)}
          onRemoved={(n) => setCommentCount((c) => Math.max(0, c - n))}
        />
      )}
      {activeExtra && <div className="border-t border-slate/10 bg-page/80 p-4">{activeExtra.panel(() => setOpen(null))}</div>}
    </article>
  )
}
