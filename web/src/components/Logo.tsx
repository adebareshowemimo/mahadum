import { cn } from '@/lib/cn'

/** Shared transparent wordmark for light and dark surfaces. */
export function Logo({ className }: { className?: string }) {
  return (
    <img
      src="/images/m360_logo_transparent.png"
      alt="Mahadum360"
      draggable={false}
      className={cn('h-9 w-auto select-none', className)}
    />
  )
}
