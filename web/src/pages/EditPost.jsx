import { Link, useNavigate, useParams } from 'react-router-dom'
import useFetch from '../lib/useFetch.js'
import Alert from '../components/ui/Alert.jsx'
import Card from '../components/ui/Card.jsx'
import PostForm from '../components/posts/PostForm.jsx'

export default function EditPost() {
  const { postId } = useParams()
  const navigate = useNavigate()
  const result = useFetch(`/posts/${postId}`)

  if (result.state === 'loading') return <p role="status" className="text-slate">Loading...</p>
  if (result.state === 'error') return <Card className="mx-auto max-w-lg"><Alert kind="error" title="Could not open this post">{result.message}</Alert></Card>

  const post = result.data.post
  const latest = post.pending_version ?? post.version
  return (
    <div className="mx-auto max-w-2xl space-y-4">
      <Link to={`/app/posts/${post.id}`} className="text-sm font-semibold text-teal-text underline">Back to the post</Link>
      <Card>
        <h1 className="text-2xl font-bold">Send a new version</h1>
        {post.pending_version && <div className="mt-3"><Alert kind="warning" title="You already have an edit waiting">Only one edit can wait at a time. The API will refuse a second one until the supervisor decides.</Alert></div>}
        <div className="mt-6">
          <PostForm
            url={`/posts/${post.id}/versions`}
            initial={latest}
            submitLabel="Send for approval"
            onSaved={() => navigate(`/app/posts/${post.id}`, { state: { notice: 'Your edit was sent to the supervisor for approval.' } })}
            onCancel={() => navigate(`/app/posts/${post.id}`)}
          />
        </div>
      </Card>
    </div>
  )
}
