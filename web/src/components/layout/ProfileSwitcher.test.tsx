import { fireEvent, render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { describe, expect, it, vi } from 'vitest'
import { ProfileSwitcher } from './ProfileSwitcher'

vi.mock('@/lib/auth/AuthProvider', () => ({ useAuth: () => ({ refresh: vi.fn() }) }))
vi.mock('@/lib/profile/ActiveProfile', () => ({
  useActiveProfile: () => ({
    learners: [{ id: 7, display_name: 'Tosin', is_child: true, pin_protected: false }],
    activeLearner: null,
    setActiveLearner: vi.fn(),
  }),
}))
vi.mock('@/components/family/SetPinModal', () => ({
  SetPinModal: ({ onClose, onSaved }: { onClose: () => void; onSaved: () => void }) => (
    <button onClick={() => { onClose(); onSaved() }}>Set PIN now</button>
  ),
}))

describe('child profile handoff', () => {
  it('requires PIN setup before opening an unprotected child profile', () => {
    render(<MemoryRouter><ProfileSwitcher /></MemoryRouter>)
    fireEvent.click(screen.getByRole('button', { name: /Profiles/ }))
    fireEvent.click(screen.getByRole('menuitemradio', { name: /Tosin/ }))
    expect(screen.getByRole('button', { name: 'Set PIN now' })).toBeInTheDocument()
  })
})
