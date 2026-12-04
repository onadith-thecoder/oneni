import { useState } from 'react'
import Alert from './ui/Alert.jsx'
import Button from './ui/Button.jsx'
import Checkbox from './ui/Checkbox.jsx'
import Modal from './ui/Modal.jsx'

function Body({ policy, minor, submitting, onAgree, onCancel }) {
  const [policyOk, setPolicyOk] = useState(false)
  const [filesOk, setFilesOk] = useState(false)

  return (
    <>
      <p className="mt-2 text-sm text-slate">Please read this short summary. It takes one minute.</p>
      <ul className="mt-4 list-disc space-y-2 pl-5 text-sm">
        <li>We keep only what ONENI needs: your name, email, institution, role, a password (stored only as a hash) and what you post.</li>
        <li>Your verification documents and video can be opened <strong>only by the ONENI admin</strong>, through private links that expire in 10 minutes. They are deleted 30 days after the admin decides.</li>
        <li>Other users see only your first name, the first letter of your last name and your role. Your email stays hidden.</li>
        <li>No advertising, no tracking, and we never sell your data.</li>
        <li>You can see, download or delete your data, or withdraw your consent, at any time.</li>
        {minor && <li><strong>You are under 16, so your parent or guardian must also approve your account by email.</strong></li>}
      </ul>

      <p className="mt-4 text-sm">
        <a href="/privacy" target="_blank" rel="noopener noreferrer" className="font-semibold text-teal-text underline">
          Read the full Privacy Policy (opens in a new tab)
        </a>
      </p>

      <div className="mt-5 space-y-3 rounded-lg bg-page p-4">
        <Checkbox checked={policyOk} onChange={(e) => setPolicyOk(e.target.checked)}>
          I have read and accept the Privacy Policy (version {policy.version}).
        </Checkbox>
        <Checkbox checked={filesOk} onChange={(e) => setFilesOk(e.target.checked)}>
          I agree that <strong>only the ONENI admin</strong> may view my verification documents and video, to check who I am.
        </Checkbox>
      </div>

      <div className="mt-6 flex flex-wrap justify-end gap-3">
        <Button variant="outline" onClick={onCancel} disabled={submitting}>Cancel</Button>
        <Button variant="gold" onClick={onAgree} disabled={!policyOk || !filesOk || submitting}>
          {submitting ? 'Creating your account...' : 'I agree and continue'}
        </Button>
      </div>
    </>
  )
}

export default function ConsentDialog({ open, onCancel, onAgree, policy, minor, submitting }) {
  return (
    <Modal open={open} onClose={onCancel} title="Before you continue">
      {policy.state === 'ok' ? (
        <Body policy={policy.data} minor={minor} submitting={submitting} onAgree={onAgree} onCancel={onCancel} />
      ) : (
        <div className="mt-4 space-y-4">
          <Alert kind={policy.state === 'error' ? 'error' : 'info'} title={policy.state === 'error' ? 'Policy unavailable' : 'Loading'}>
            {policy.state === 'error' ? policy.message : 'Loading the Privacy Policy...'}
          </Alert>
          <Button variant="outline" onClick={onCancel}>Close</Button>
        </div>
      )}
    </Modal>
  )
}
