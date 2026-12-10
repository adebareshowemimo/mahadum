import { fireEvent, render, screen } from '@testing-library/react'
import { MemoryRouter } from 'react-router-dom'
import { describe, expect, it, vi } from 'vitest'
import { ConceptHeader } from './ConceptHeader'

vi.mock('@/lib/auth/AuthProvider', () => ({
  useAuth: () => ({
    status: 'authenticated',
    user: {
      child_restricted: true,
      user: { name: 'Young learner', first_name: 'Young', email: 'parent@example.test', roles: ['parent'] },
    },
    logout: vi.fn(),
  }),
}))
vi.mock('@/components/adverts/AdvertLeaderboard', () => ({ AdvertLeaderboard: () => null }))

describe('public account menu in child mode', () => {
  it('hides the parent email and adult links', () => {
    render(<MemoryRouter><ConceptHeader /></MemoryRouter>)
    fireEvent.click(screen.getByRole('button', { name: /Young/ }))
    expect(screen.queryByText('parent@example.test')).not.toBeInTheDocument()
    expect(screen.getByRole('menuitem', { name: /Continue learning/ })).toHaveAttribute('href', '/learn')
    expect(screen.queryByRole('menuitem', { name: /Family hub/ })).not.toBeInTheDocument()
  })
})
