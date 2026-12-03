import ReactMarkdown from 'react-markdown'
import remarkGfm from 'remark-gfm'
import { slugify } from '../lib/format.js'

function textOf(children) {
  if (typeof children === 'string') return children
  if (Array.isArray(children)) return children.map(textOf).join('')
  return children?.props?.children ? textOf(children.props.children) : ''
}

// Raw HTML inside the Markdown is NOT rendered (react-markdown escapes it), so the policy text can never run scripts.
const components = {
  h1: ({ children }) => <h1 className="text-3xl font-extrabold">{children}</h1>,
  h2: ({ children }) => (
    <h2 id={slugify(textOf(children))} className="mt-10 scroll-mt-6 text-xl font-bold">{children}</h2>
  ),
  h3: ({ children }) => <h3 className="mt-6 text-lg font-semibold">{children}</h3>,
  p: ({ children }) => <p className="mt-3 leading-relaxed text-ink">{children}</p>,
  ul: ({ children }) => <ul className="mt-3 list-disc space-y-1 pl-6">{children}</ul>,
  ol: ({ children }) => <ol className="mt-3 list-decimal space-y-1 pl-6">{children}</ol>,
  a: ({ href, children }) => (
    <a href={href} target="_blank" rel="noopener noreferrer" className="font-semibold text-teal-text underline">{children}</a>
  ),
  table: ({ children }) => (
    <div className="mt-4 overflow-x-auto"><table className="w-full border-collapse text-left text-sm">{children}</table></div>
  ),
  th: ({ children }) => <th className="border border-slate/20 bg-page px-3 py-2 font-semibold">{children}</th>,
  td: ({ children }) => <td className="border border-slate/20 px-3 py-2 align-top">{children}</td>,
}

export default function Markdown({ children }) {
  return <ReactMarkdown remarkPlugins={[remarkGfm]} components={components}>{children}</ReactMarkdown>
}
