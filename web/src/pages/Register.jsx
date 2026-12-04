import { useEffect, useRef, useState } from 'react'
import { Link, Navigate } from 'react-router-dom'
import useAuth from '../context/useAuth.js'
import useFetch from '../lib/useFetch.js'
import { api, apiError } from '../lib/api.js'
import { homePath } from '../lib/nav.js'
import Alert from '../components/ui/Alert.jsx'
import Button from '../components/ui/Button.jsx'
import Card from '../components/ui/Card.jsx'
import ChoiceGroup from '../components/ui/ChoiceGroup.jsx'
import Input from '../components/ui/Input.jsx'
import ConsentDialog from '../components/ConsentDialog.jsx'

const roles = [
  { value: 'student', label: 'Student' },
  { value: 'supervisor', label: 'Supervisor / Teacher' },
  { value: 'industry_expert', label: 'Industry expert' },
]
const institutionTypes = [
  { value: 'school', label: 'School' },
  { value: 'university', label: 'University' },
  { value: 'company', label: 'Company' },
]
const ages = [
  { value: '16_or_over', label: '16 or over' },
  { value: 'under_16', label: 'Under 16', hint: 'A parent or guardian must approve' },
]
const visibleFields = [
  'role', 'first_name', 'last_name', 'email', 'password', 'password_confirmation',
  'institution_name', 'institution_type', 'age_declaration', 'guardian_name', 'guardian_email',
]

const emptyForm = {
  role: 'student', first_name: '', last_name: '', email: '', password: '', password_confirmation: '',
  institution_name: '', institution_type: '', age: '', guardian_name: '', guardian_email: '',
}

const emailOk = (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)

function validate(f) {
  const e = {}
  if (!f.first_name.trim()) e.first_name = 'Enter your first name.'
  if (!f.last_name.trim()) e.last_name = 'Enter your last name.'
  if (!emailOk(f.email.trim())) e.email = 'Enter a valid email address.'
  if (f.password.length < 10 || !/[A-Za-z]/.test(f.password) || !/\d/.test(f.password)) {
    e.password = 'Use at least 10 characters with letters and numbers.'
  }
  if (f.password_confirmation !== f.password) e.password_confirmation = 'The two passwords do not match.'
  if (!f.institution_name.trim()) e.institution_name = 'Enter the name of your school, university or company.'
  if (!f.institution_type) e.institution_type = 'Choose one.'
  if (f.role === 'student') {
    if (!f.age) e.age_declaration = 'Tell us if you are 16 or over.'
    if (f.age === 'under_16') {
      if (!f.guardian_name.trim()) e.guardian_name = "Enter your parent's or guardian's name."
      if (!emailOk(f.guardian_email.trim())) e.guardian_email = "Enter your parent's or guardian's email address."
      else if (f.guardian_email.trim().toLowerCase() === f.email.trim().toLowerCase()) {
        e.guardian_email = 'This must be a different email address from yours.'
      }
    }
  }
  return e
}

function PasswordRules({ value }) {
  const rules = [
    ['At least 10 characters', value.length >= 10],
    ['Contains letters', /[A-Za-z]/.test(value)],
    ['Contains numbers', /\d/.test(value)],
  ]
  return (
    <ul className="mt-1 space-y-0.5 text-xs" aria-label="Password rules">
      {rules.map(([text, met]) => (
        <li key={text} className={met ? 'font-semibold text-teal-text' : 'text-slate'}>
          <span aria-hidden="true">{met ? '✓ ' : '○ '}</span>{text}{met && <span className="sr-only"> (done)</span>}
        </li>
      ))}
    </ul>
  )
}

export default function Register() {
  const { user, signIn } = useAuth()
  const policy = useFetch('/privacy-policy')
  const formRef = useRef(null)
  const [form, setForm] = useState(emptyForm)
  const [errors, setErrors] = useState({})
  const [extraErrors, setExtraErrors] = useState([])
  const [formError, setFormError] = useState(null)
  const [errorTick, setErrorTick] = useState(0)
  const [modalOpen, setModalOpen] = useState(false)
  const [submitting, setSubmitting] = useState(false)

  useEffect(() => {
    if (errorTick > 0) formRef.current?.querySelector('[aria-invalid="true"]')?.focus()
  }, [errorTick])

  if (user) return <Navigate to={homePath(user)} replace />

  const isStudent = form.role === 'student'
  const minor = isStudent && form.age === 'under_16'
  const set = (name) => (event) => setForm((f) => ({ ...f, [name]: event.target.value }))
  const setValue = (name) => (value) => setForm((f) => ({ ...f, [name]: value }))

  function handleNext(event) {
    event.preventDefault()
    const found = validate(form)
    setErrors(found)
    setExtraErrors([])
    setFormError(null)
    if (Object.keys(found).length > 0) {
      setErrorTick((t) => t + 1)
      return
    }
    setModalOpen(true)
  }

  async function handleAgree() {
    setSubmitting(true)
    const payload = {
      role: form.role,
      first_name: form.first_name.trim(),
      last_name: form.last_name.trim(),
      email: form.email.trim(),
      password: form.password,
      password_confirmation: form.password_confirmation,
      institution_name: form.institution_name.trim(),
      institution_type: form.institution_type,
      consent: true,
      consent_files: true,
      policy_version: policy.data.version,
      age_declaration: isStudent ? form.age : '16_or_over',
    }
    if (minor) {
      payload.guardian_name = form.guardian_name.trim()
      payload.guardian_email = form.guardian_email.trim()
    }
    try {
      const { data } = await api.post('/register', payload)
      signIn(data.token, data.user)
    } catch (err) {
      const { message, fields } = apiError(err)
      setModalOpen(false)
      setSubmitting(false)
      setErrors(fields)
      setExtraErrors(Object.entries(fields).filter(([k]) => !visibleFields.includes(k)).map(([, v]) => v))
      setFormError(Object.keys(fields).length === 0 ? message : null)
      setErrorTick((t) => t + 1)
    }
  }

  return (
    <Card className="mx-auto max-w-xl">
      <h1 className="text-2xl font-bold">Create your account</h1>
      <p className="mt-1 text-sm text-slate">Step 1 of 3: your details. Next you will verify your email, then upload documents and a short video.</p>

      <form ref={formRef} onSubmit={handleNext} className="mt-6 space-y-5" noValidate>
        {formError && <Alert kind="error" title="Could not create the account">{formError}</Alert>}
        {extraErrors.length > 0 && <Alert kind="error" title="Please check">{extraErrors.join(' ')}</Alert>}

        <ChoiceGroup legend="I am a..." name="role" options={roles} value={form.role} error={errors.role}
          onChange={(v) => setForm((f) => ({ ...f, role: v, age: v === 'student' ? f.age : '' }))} />

        <div className="grid gap-4 sm:grid-cols-2">
          <Input label="First name" autoComplete="given-name" value={form.first_name} onChange={set('first_name')} error={errors.first_name} />
          <Input label="Last name" autoComplete="family-name" value={form.last_name} onChange={set('last_name')} error={errors.last_name} />
        </div>

        <Input label="Email address" type="email" autoComplete="email" value={form.email} onChange={set('email')} error={errors.email} />

        <div>
          <Input label="Password" type="password" autoComplete="new-password" value={form.password} onChange={set('password')} error={errors.password} />
          <PasswordRules value={form.password} />
        </div>
        <Input label="Confirm password" type="password" autoComplete="new-password" value={form.password_confirmation} onChange={set('password_confirmation')} error={errors.password_confirmation} />

        <Input label="School, university or company name" value={form.institution_name} onChange={set('institution_name')} error={errors.institution_name} />
        <ChoiceGroup legend="Institution type" name="institution_type" options={institutionTypes} value={form.institution_type} onChange={setValue('institution_type')} error={errors.institution_type} />

        {isStudent && (
          <ChoiceGroup legend="Your age" name="age" options={ages} value={form.age} onChange={setValue('age')} error={errors.age_declaration} />
        )}

        {minor && (
          <fieldset className="space-y-4 rounded-lg border-l-4 border-pink bg-pink/10 p-4">
            <legend className="px-1 text-sm font-bold text-pink-text">Parent or guardian</legend>
            <p className="text-sm">We will email your parent or guardian a link to approve your account. An admin cannot approve it until they do.</p>
            <Input label="Parent or guardian name" value={form.guardian_name} onChange={set('guardian_name')} error={errors.guardian_name} />
            <Input label="Parent or guardian email" type="email" value={form.guardian_email} onChange={set('guardian_email')} error={errors.guardian_email} />
          </fieldset>
        )}

        <div className="flex flex-wrap gap-3">
          <Button type="submit">Next: review the Privacy Policy</Button>
          <Link to="/" className="inline-flex items-center px-2 text-sm font-semibold text-slate underline">Cancel</Link>
        </div>
      </form>

      <p className="mt-4 text-sm text-slate">
        Already have an account? <Link to="/login" className="font-semibold text-teal-text underline">Log in</Link>
      </p>

      <ConsentDialog open={modalOpen} onCancel={() => setModalOpen(false)} onAgree={handleAgree} policy={policy} minor={minor} submitting={submitting} />
    </Card>
  )
}
