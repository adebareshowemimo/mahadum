import { useState, type FormEvent } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import {
  Alert,
  Avatar,
  Badge,
  Button,
  Card,
  CardBody,
  CardHeader,
  CardTitle,
  Icon,
  Input,
  learnerAvatarPresetId,
  LinkButton,
  Modal,
  Skeleton,
} from '@/components/ui'
import { ApiError, familyApi } from '@/lib/api'
import { SetPinModal } from '@/components/family/SetPinModal'
import { formatMoney } from '@/lib/format'
import { useConfig } from '@/lib/config/useConfig'
import { useAddChild, useFamily } from '@/lib/family/queries'

export function FamilyPage() {
  const { data: family, isLoading, isError } = useFamily()
  const [addOpen, setAddOpen] = useState(false)
  const [pinLearner, setPinLearner] = useState<{ id: number; display_name: string; pin_protected: boolean } | null>(null)
  const [partnersLearner, setPartnersLearner] = useState<{ id: number; display_name: string } | null>(null)

  if (isLoading) return <PageSkeleton />
  if (isError || !family) {
    return <Alert variant="danger">We couldn’t load your family. Please refresh and try again.</Alert>
  }

  const atLimit = family.learners.length >= family.child_limit
  const childrenWithoutPin = family.learners.filter((learner) => learner.is_child && !learner.pin_protected)

  return (
    <div className="flex flex-col gap-8">
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="font-display text-2xl font-bold text-foreground">{family.name}</h1>
          <p className="mt-1 text-muted">
            {family.learners.length} of {family.child_limit} profiles
          </p>
        </div>
        <Button variant="parent" leftIcon={<Icon name="users" className="size-[18px]" />} disabled={atLimit} onClick={() => setAddOpen(true)}>
          Add child
        </Button>
      </div>

      {childrenWithoutPin.length > 0 && (
        <Alert variant="warning">
          {childrenWithoutPin.length} child profile{childrenWithoutPin.length === 1 ? ' needs' : 's need'} a parent PIN.
          Set each PIN below, then open the child’s learning profile before handing over this device.
          The adult account contains billing and contact details.
        </Alert>
      )}

      <div className="grid gap-4 sm:grid-cols-2">
        {!!family.pending_study_rewards && <Alert variant="warning">{family.pending_study_rewards} study reward{family.pending_study_rewards === 1 ? '' : 's'} waiting for family coins. <Link to="/wallet" className="font-semibold underline">Check wallet</Link></Alert>}
        <Card className="sm:col-span-2"><CardBody className="flex flex-wrap items-center justify-between gap-3"><p className="text-sm text-muted">Set shared lesson goals, manage family coin pools and send encouragement.</p><LinkButton to="/family/goals" variant="outline">Family goals</LinkButton></CardBody></Card>
        <Card>
          <CardHeader>
            <CardTitle>Wallet</CardTitle>
          </CardHeader>
          <CardBody className="flex flex-col gap-3">
            <div className="flex items-baseline gap-2">
              <Icon name="coin" className="size-8 text-gold-600" />
              <span className="font-display text-2xl font-bold text-foreground">
                {family.wallet.coin_balance.toLocaleString()}
              </span>
              <span className="text-muted">coins</span>
            </div>
            <p className="text-sm text-muted">
              Cash balance: {formatMoney(family.wallet.currency_minor, family.wallet.currency)}
            </p>
            <LinkButton to="/wallet" variant="secondary" size="sm">
              Manage wallet
            </LinkButton>
          </CardBody>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Parental PINs</CardTitle>
          </CardHeader>
          <CardBody className="flex flex-col gap-3">
            <div className="flex items-center gap-2">
              <Icon name="shield" className="text-muted" />
              <Badge variant={childrenWithoutPin.length === 0 ? 'success' : 'warning'}>
                {family.learners.filter((l) => l.pin_protected).length} of{' '}
                {family.learners.filter((l) => l.is_child).length} protected
              </Badge>
            </div>
            <p className="text-sm text-muted">
              Keep each parent PIN private. It is required to return from child learning to the adult account.
            </p>
          </CardBody>
        </Card>
      </div>

      <section>
        <h2 className="mb-3 font-display text-lg font-bold text-foreground">Family members</h2>
        <div className="grid items-start gap-4 [grid-template-columns:repeat(auto-fill,minmax(min(100%,18rem),1fr))]">
          <Card>
            <CardBody className="flex items-center gap-3">
              <Avatar name={family.parent.name} />
              <div className="min-w-0 flex-1">
                <p className="truncate font-semibold text-foreground">{family.parent.name}</p>
                <p className="truncate text-xs text-muted">{family.parent.email}</p>
              </div>
              <Badge variant="primary">Parent</Badge>
            </CardBody>
          </Card>

          {family.learners.map((l) => (
            <Card key={l.id}>
              <CardBody className="flex flex-col gap-4">
                <Link
                  to={`/family/children/${l.id}`}
                  className="group flex items-center gap-3 rounded-lg focus:outline-none focus:ring-2 focus:ring-ring"
                  aria-label={`View ${l.display_name}'s profile`}
                >
                  <Avatar name={l.display_name} src={l.avatar_url ?? undefined} avatarId={l.avatar_id ?? learnerAvatarPresetId(l.id)} />
                  <div className="min-w-0 flex-1">
                    <p className="break-words font-semibold text-foreground group-hover:text-primary">{l.display_name}</p>
                    {l.is_child && <Badge variant="info" className="mt-1">Child</Badge>}
                  </div>
                  <Icon name="chevron" className="size-4 shrink-0 -rotate-90 text-subtle group-hover:text-primary" />
                </Link>
                <dl className="grid grid-cols-2 gap-x-3 gap-y-3 rounded-xl bg-foreground/5 p-3">
                  {[
                    ['Lessons completed', l.lessons_completed ?? 0],
                    ['Streak', `${l.streak_days ?? 0} days`],
                    ['Speaking', l.speaking_score ?? '—'],
                    ['Rank', l.rank ? `#${l.rank}` : '—'],
                    ['Coins', l.coin_balance.toLocaleString()],
                    ['Allowance', formatMoney(l.currency_minor, family.wallet.currency)],
                  ].map(([label, value]) => (
                    <div key={label} className="min-w-0">
                      <dt className="text-xs text-muted">{label}</dt>
                      <dd className="mt-0.5 break-words text-sm font-semibold tabular-nums text-foreground">{value}</dd>
                    </div>
                  ))}
                </dl>
                {l.is_child && (
                  <div className="flex flex-wrap gap-2">
                    <Button type="button" size="sm" variant="secondary" className="grow" onClick={() => setPartnersLearner(l)}>
                      Practice partners
                    </Button>
                    <Button
                      type="button"
                      variant="outline"
                      size="sm"
                      className="grow"
                      leftIcon={<Icon name="shield" className="size-4" />}
                      onClick={() => setPinLearner(l)}
                    >
                      {l.pin_protected ? 'Change PIN' : 'Set PIN'}
                    </Button>
                  </div>
                )}
              </CardBody>
            </Card>
          ))}
        </div>

        {family.learners.length === 0 && (
          <Card className="mt-3">
            <CardBody className="flex flex-col items-center gap-3 py-10 text-center">
              <span className="text-4xl" aria-hidden="true">
                🧒
              </span>
              <p className="max-w-xs text-sm text-muted">
                No child profiles yet. Add your first one to start their learning journey.
              </p>
              <Button variant="parent" disabled={atLimit} onClick={() => setAddOpen(true)}>
                Add child
              </Button>
            </CardBody>
          </Card>
        )}
      </section>

      <AddChildModal open={addOpen} onClose={() => setAddOpen(false)} />
      {partnersLearner && <PracticePartnersModal learner={partnersLearner} onClose={() => setPartnersLearner(null)} />}
      {pinLearner && (
        <SetPinModal
          open
          onClose={() => setPinLearner(null)}
          learnerId={pinLearner.id}
          learnerName={pinLearner.display_name}
          hasPin={pinLearner.pin_protected}
        />
      )}
    </div>
  )
}

function PracticePartnersModal({ learner, onClose }: { learner: { id: number; display_name: string }; onClose: () => void }) {
  const queryClient = useQueryClient()
  const key = ['family', 'practice-partners', learner.id]
  const partners = useQuery({ queryKey: key, queryFn: () => familyApi.practicePartners(learner.id) })
  const [email, setEmail] = useState('')
  const [error, setError] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)

  async function add(event: FormEvent) {
    event.preventDefault(); setBusy(true); setError(null)
    try {
      await familyApi.addPracticePartner(learner.id, email)
      await queryClient.invalidateQueries({ queryKey: key })
      await queryClient.invalidateQueries({ queryKey: ['practice-contacts', learner.id] })
      setEmail('')
    } catch (err) { setError(err instanceof ApiError ? err.message : 'Could not add this practice partner.') }
    finally { setBusy(false) }
  }

  async function remove(id: number) {
    setBusy(true); setError(null)
    try {
      await familyApi.removePracticePartner(learner.id, id)
      await queryClient.invalidateQueries({ queryKey: key })
      await queryClient.invalidateQueries({ queryKey: ['practice-contacts', learner.id] })
    } catch (err) { setError(err instanceof ApiError ? err.message : 'Could not remove this practice partner.') }
    finally { setBusy(false) }
  }

  return <Modal open onClose={onClose} title={`Practice partners for ${learner.display_name}`} description="Only adults you approve here can be invited to practise with this child.">
    <form onSubmit={add} className="flex flex-col gap-3">
      {error && <Alert variant="danger">{error}</Alert>}
      <Input type="email" label="Registered parent, guardian or teacher email" value={email} onChange={(event) => setEmail(event.target.value)} required />
      <Button type="submit" variant="parent" loading={busy} disabled={!email.trim()}>Add practice partner</Button>
    </form>
    <div className="mt-4 space-y-2">{partners.isLoading && <Skeleton className="h-12" />}{partners.data?.length === 0 && <p className="text-sm text-muted">No approved partners yet.</p>}{partners.data?.map((partner) => <div key={partner.id} className="flex items-center justify-between gap-3 rounded-xl border border-border p-3"><span className="min-w-0 text-sm"><strong className="block truncate">{partner.name}</strong><span className="block truncate text-muted">{partner.email}</span></span><Button size="sm" variant="secondary" disabled={busy} onClick={() => void remove(partner.id)}>Remove</Button></div>)}</div>
  </Modal>
}

function AddChildModal({ open, onClose }: { open: boolean; onClose: () => void }) {
  const addChild = useAddChild()
  const { data: config } = useConfig()
  const languages = config?.languages ?? []

  const [values, setValues] = useState({ display_name: '', date_of_birth: '', target_language_id: '', learning_goal: '', pin: '' })
  const [consent, setConsent] = useState(false)
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({})
  const [formError, setFormError] = useState<string | null>(null)

  function reset() {
    setValues({ display_name: '', date_of_birth: '', target_language_id: '', learning_goal: '', pin: '' })
    setConsent(false)
    setFieldErrors({})
    setFormError(null)
  }

  async function onSubmit(e: FormEvent) {
    e.preventDefault()
    setFieldErrors({})
    setFormError(null)
    try {
      await addChild.mutateAsync({
        display_name: values.display_name,
        date_of_birth: values.date_of_birth || undefined,
        target_language_id: values.target_language_id ? Number(values.target_language_id) : undefined,
        learning_goal: values.learning_goal || undefined,
        pin: values.pin,
        consent,
      })
      reset()
      onClose()
    } catch (err) {
      if (err instanceof ApiError) {
        setFieldErrors(err.fieldErrors)
        if (!Object.keys(err.fieldErrors).length) setFormError(err.message)
      } else {
        setFormError('Something went wrong. Please try again.')
      }
    }
  }

  return (
    <Modal open={open} onClose={onClose} title="Add a child" description="Create a learner profile for your child.">
      <form onSubmit={onSubmit} className="flex flex-col gap-4" noValidate>
        {formError && <Alert variant="danger">{formError}</Alert>}
        <Input
          label="Display name"
          value={values.display_name}
          onChange={(e) => setValues((v) => ({ ...v, display_name: e.target.value }))}
          error={fieldErrors.display_name}
          autoFocus
          required
        />
        <Input
          label="Parent PIN"
          type="password"
          inputMode="numeric"
          maxLength={4}
          value={values.pin}
          onChange={(e) => setValues((v) => ({ ...v, pin: e.target.value.replace(/\D/g, '').slice(0, 4) }))}
          error={fieldErrors.pin}
          hint="Choose four digits privately. You will need this PIN to return from your child's learning space to the adult account."
          required
        />
        <Input
          label="Date of birth"
          type="date"
          max={new Date().toISOString().slice(0, 10)}
          value={values.date_of_birth}
          onChange={(e) => setValues((v) => ({ ...v, date_of_birth: e.target.value }))}
          error={fieldErrors.date_of_birth}
          hint="Used to apply the right privacy protections."
        />
        <label className="flex flex-col gap-1.5">
          <span className="text-sm font-semibold text-foreground">Language to learn</span>
          <select
            value={values.target_language_id}
            onChange={(e) => setValues((v) => ({ ...v, target_language_id: e.target.value }))}
            className="h-11 rounded-xl border border-border-strong bg-surface px-3 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
          >
            <option value="">Choose later</option>
            {languages.map((lang) => (
              <option key={lang.id} value={lang.id}>
                {lang.name}
              </option>
            ))}
          </select>
        </label>
        <label className="flex flex-col gap-1.5">
          <span className="text-sm font-semibold text-foreground">Why is this child learning?</span>
          <select value={values.learning_goal} onChange={e => setValues(v => ({ ...v, learning_goal: e.target.value }))} className="h-11 rounded-xl border border-border-strong bg-surface px-3 text-sm text-foreground">
            <option value="">Choose later</option>
            {(config?.learning_goals ?? []).map(goal => <option key={goal.key} value={goal.key}>{goal.label}</option>)}
          </select>
          {fieldErrors.learning_goal && <span className="text-xs text-danger">{fieldErrors.learning_goal}</span>}
        </label>
        <label className="flex items-start gap-2.5 text-sm text-foreground">
          <input
            type="checkbox"
            checked={consent}
            onChange={(e) => setConsent(e.target.checked)}
            className="mt-0.5 size-4 rounded border-border-strong text-primary focus:ring-ring"
          />
          <span>
            I am the parent or legal guardian and I consent to creating and managing this child’s account.
          </span>
        </label>
        {fieldErrors.consent && <p className="-mt-2 text-xs font-medium text-danger">{fieldErrors.consent}</p>}
        <div className="flex gap-2">
          <Button type="button" variant="secondary" fullWidth onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" variant="parent" fullWidth loading={addChild.isPending}>
            Add child
          </Button>
        </div>
      </form>
    </Modal>
  )
}


function PageSkeleton() {
  return (
    <div className="flex flex-col gap-8">
      <Skeleton className="h-8 w-48" />
      <div className="grid gap-4 sm:grid-cols-2">
        <Skeleton className="h-40" />
        <Skeleton className="h-40" />
      </div>
      <Skeleton className="h-32" />
    </div>
  )
}
