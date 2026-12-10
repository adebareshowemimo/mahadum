import { useEffect, useRef, useState } from 'react'
import { createPortal } from 'react-dom'
import { useNavigate } from 'react-router-dom'
import { Avatar, Button, CodeInput, Icon, learnerAvatarPresetId } from '@/components/ui'
import { cn } from '@/lib/cn'
import { ApiError, profileApi, type LearnerProfile } from '@/lib/api'
import { useActiveProfile } from '@/lib/profile/ActiveProfile'
import { useAuth } from '@/lib/auth/AuthProvider'
import { SetPinModal } from '@/components/family/SetPinModal'

const PIN_LENGTH = 4

/** Profile control; a parent PIN protects the return to adult mode. */
export function ProfileSwitcher({ placement = 'topbar' }: { placement?: 'topbar' | 'sidebar' }) {
  const navigate = useNavigate()
  const { refresh } = useAuth()
  const { learners, activeLearner, setActiveLearner } = useActiveProfile()
  const [open, setOpen] = useState(false)
  const [pendingSetup, setPendingSetup] = useState<LearnerProfile | null>(null)
  const [switchError, setSwitchError] = useState<string | null>(null)
  const [pendingExit, setPendingExit] = useState(false)
  const ref = useRef<HTMLDivElement>(null)

  useEffect(() => {
    if (!open) return
    function onDown(e: MouseEvent) {
      if (ref.current && !ref.current.contains(e.target as Node)) setOpen(false)
    }
    document.addEventListener('mousedown', onDown)
    return () => document.removeEventListener('mousedown', onDown)
  }, [open])

  if (learners.length === 0) return null

  async function enter(learner: LearnerProfile) {
    setSwitchError(null)
    await profileApi.switch(learner.id)
    setActiveLearner(learner.id)
    await refresh(true)
    setOpen(false)
    navigate('/learn')
  }

  function onSelect(learner: LearnerProfile) {
    if (learner.id === activeLearner?.id) {
      setOpen(false)
      return
    }
    if (learner.is_child && !learner.pin_protected) setPendingSetup(learner)
    else void enter(learner).catch((err) => setSwitchError(err instanceof ApiError ? err.message : 'Could not open this profile.'))
  }

  async function exitToParent(pin: string) {
    await profileApi.exit(pin)
    setActiveLearner(null)
    await refresh(true)
    setOpen(false)
    setPendingExit(false)
    navigate('/home')
  }

  return (
    <div className={cn('relative', placement === 'sidebar' && 'w-full')} ref={ref}>
      <button
        onClick={() => setOpen((v) => !v)}
        className={cn('relative flex items-center gap-2 p-1 pr-2 hover:bg-surface-muted', placement === 'sidebar' ? 'w-full rounded-xl text-left' : 'rounded-full')}
        aria-haspopup="menu"
        aria-expanded={open}
        title="Switch profile"
      >
        {activeLearner ? (
          <Avatar name={activeLearner.display_name} src={activeLearner.avatar_url ?? undefined} avatarId={activeLearner.avatar_id ?? learnerAvatarPresetId(activeLearner.id)} size="sm" />
        ) : (
          <span className="flex size-8 items-center justify-center rounded-full bg-surface-muted text-muted">
            <Icon name="users" className="size-[18px]" />
          </span>
        )}
        <span className={cn('min-w-0 flex-1 truncate text-sm font-medium text-foreground', placement !== 'sidebar' && 'hidden max-w-[8rem] sm:inline')}>
          {activeLearner ? activeLearner.display_name : 'Profiles'}
        </span>
        <Icon name="chevron" className="size-4 text-muted" />
      </button>

      {open && (
        <div
          role="menu"
          className={cn('absolute z-50 w-64 overflow-hidden rounded-xl border border-border bg-surface shadow-lg animate-step-in', placement === 'sidebar' ? 'bottom-full left-0 mb-2' : 'right-0 mt-2')}
        >
          <p className="px-4 pb-1 pt-3 text-[11px] font-semibold uppercase tracking-wide text-subtle">
            Learner profiles
          </p>
          {switchError && <p className="px-4 pb-2 text-xs text-danger">{switchError}</p>}
          <ul className="max-h-72 overflow-y-auto pb-1">
            {learners.filter((learner) => !activeLearner?.is_child || learner.id === activeLearner.id).map((learner) => {
              const active = learner.id === activeLearner?.id
              return (
                <li key={learner.id}>
                  <button
                    role="menuitemradio"
                    aria-checked={active}
                    onClick={() => onSelect(learner)}
                    className={cn(
                      'flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm hover:bg-surface-muted',
                      active && 'bg-primary-soft',
                    )}
                  >
                    <Avatar name={learner.display_name} src={learner.avatar_url ?? undefined} avatarId={learner.avatar_id ?? learnerAvatarPresetId(learner.id)} size="sm" />
                    <span className="min-w-0 flex-1">
                      <span className="block truncate font-medium text-foreground">
                        {learner.display_name}
                      </span>
                      {learner.target_language && (
                        <span className="block text-xs uppercase text-muted">
                          {learner.target_language}
                        </span>
                      )}
                    </span>
                    {learner.pin_protected && <Icon name="shield" className="size-4 text-muted" />}
                    {active && <Icon name="chevron" className="size-4 rotate-90 text-primary" />}
                  </button>
                </li>
              )
            })}
          </ul>

          {activeLearner?.is_child && (
            <button
              role="menuitem"
              onClick={() => setPendingExit(true)}
              className="flex min-h-11 w-full items-center gap-2.5 border-t border-border px-4 py-2.5 text-sm text-foreground hover:bg-surface-muted"
            >
              <Icon name="logout" className="size-[18px] text-muted" />
              Exit to parent
            </button>
          )}
        </div>
      )}

      {pendingSetup && (
        <SetPinModal
          open
          learnerId={pendingSetup.id}
          learnerName={pendingSetup.display_name}
          hasPin={false}
          onClose={() => setPendingSetup(null)}
          onSaved={() => void enter(pendingSetup).catch((err) => setSwitchError(err instanceof ApiError ? err.message : 'Could not open this profile.'))}
        />
      )}
      {pendingExit && activeLearner && (
        <PinModal learner={activeLearner} onCancel={() => setPendingExit(false)} onConfirm={exitToParent} />
      )}
    </div>
  )
}

function PinModal({
  learner,
  onCancel,
  onConfirm,
}: {
  learner: LearnerProfile
  onCancel: () => void
  onConfirm: (pin: string) => Promise<void>
}) {
  const [pin, setPin] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [submitting, setSubmitting] = useState(false)

  async function submit() {
    if (pin.length < PIN_LENGTH) return
    setSubmitting(true)
    setError(null)
    try {
      await onConfirm(pin)
    } catch (err) {
      setError(err instanceof ApiError ? err.message : 'Could not switch profile.')
      setPin('')
    } finally {
      setSubmitting(false)
    }
  }

  // Portaled to <body>: the topbar header uses `backdrop-blur`, and any ancestor
  // with a filter/backdrop-filter/transform creates a new containing block for
  // `position: fixed` descendants — without the portal this modal ends up pinned
  // to the header's small bounding box instead of centered on the viewport.
  return createPortal(
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div className="absolute inset-0 bg-charcoal-900/60" onClick={onCancel} aria-hidden="true" />
      <div
        role="dialog"
        aria-modal="true"
        aria-label={`Enter PIN for ${learner.display_name}`}
        className="relative w-full max-w-sm rounded-2xl border border-border bg-surface p-8 shadow-xl animate-step-in"
      >
        <div className="flex flex-col items-center gap-4 text-center">
          <Avatar name={learner.display_name} src={learner.avatar_url ?? undefined} avatarId={learner.avatar_id ?? learnerAvatarPresetId(learner.id)} size="lg" />
          <div>
            <h2 className="font-display text-xl font-bold text-foreground">{learner.display_name}</h2>
            <p className="mt-1 text-sm text-muted">Enter the parental PIN to continue.</p>
          </div>

          <form
            className="mt-2 flex flex-col items-center gap-4"
            onSubmit={(e) => {
              e.preventDefault()
              void submit()
            }}
          >
            <CodeInput
              value={pin}
              onChange={(v) => {
                setPin(v)
                setError(null)
              }}
              length={PIN_LENGTH}
              mask
              error={!!error}
              aria-label="Parental PIN"
            />
            {error && <p className="text-xs font-medium text-danger">{error}</p>}
            <div className="mt-1 flex w-full gap-2">
              <Button type="button" variant="secondary" fullWidth onClick={onCancel}>
                Cancel
              </Button>
              <Button type="submit" fullWidth loading={submitting} disabled={pin.length < PIN_LENGTH}>
                Continue
              </Button>
            </div>
          </form>
        </div>
      </div>
    </div>,
    document.body,
  )
}
