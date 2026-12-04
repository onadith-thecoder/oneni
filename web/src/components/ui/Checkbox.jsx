import { useId } from 'react'

export default function Checkbox({ children, className = '', ...props }) {
  const id = useId()
  return (
    <div className={`flex items-start gap-3 ${className}`}>
      <input id={id} type="checkbox" className="mt-1 h-5 w-5 shrink-0 accent-ink" {...props} />
      <label htmlFor={id} className="text-sm leading-relaxed">{children}</label>
    </div>
  )
}
