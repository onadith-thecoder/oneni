const variants = {
  primary: 'bg-ink text-white hover:bg-slate',
  accent: 'bg-teal text-ink hover:brightness-95',
  gold: 'bg-gold text-ink hover:brightness-95',
  outline: 'border border-slate bg-white text-ink hover:bg-page',
  highlight: 'bg-violet-text text-white hover:bg-pink-text',
  danger: 'bg-danger text-white hover:brightness-90',
}

export default function Button({ variant = 'primary', className = '', type = 'button', ...props }) {
  return (
    <button
      type={type}
      className={`inline-flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-50 ${variants[variant]} ${className}`}
      {...props}
    />
  )
}
