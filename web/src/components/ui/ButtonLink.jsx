import { Link } from 'react-router-dom'
import { buttonClass } from './buttonStyles.js'

export default function ButtonLink({ variant = 'primary', className = '', ...props }) {
  return <Link className={buttonClass(variant, className)} {...props} />
}
