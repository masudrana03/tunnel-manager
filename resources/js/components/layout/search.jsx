import { useState, useEffect } from 'react'
import { Search as SearchIcon } from 'lucide-react'
import { cn } from '@/lib/utils'
import { Button } from '@/components/ui/button'
import {
  CommandDialog,
  CommandEmpty,
  CommandGroup,
  CommandInput,
  CommandItem,
  CommandList,
} from '@/components/ui/command'
import { router } from '@inertiajs/react'
import { usePage } from '@inertiajs/react'

const searchItems = [
  { label: 'Dashboard', href: '/dashboard', icon: 'LayoutDashboard' },
  { label: 'Users', href: '/users', icon: 'Users' },
  { label: 'Tasks', href: '/tasks', icon: 'ListTodo' },
  { label: 'Apps', href: '/apps', icon: 'Package' },
  { label: 'Settings', href: '/settings/profile', icon: 'Settings' },
]

export function Search({
  className = '',
  placeholder = 'Search',
}) {
  const [open, setOpen] = useState(false)
  const { url } = usePage()

  useEffect(() => {
    const down = (e) => {
      if ((e.key === 'k' && (e.metaKey || e.ctrlKey)) || e.key === '/') {
        e.preventDefault()
        setOpen((open) => !open)
      }
    }

    document.addEventListener('keydown', down)
    return () => document.removeEventListener('keydown', down)
  }, [])

  return (
    <>
      <Button
        variant='outline'
        className={cn(
          'group relative h-8 w-full flex-1 justify-start rounded-md bg-muted/25 text-sm font-normal text-muted-foreground shadow-none hover:bg-accent sm:w-40 sm:pe-12 md:flex-none lg:w-52 xl:w-64',
          className
        )}
        onClick={() => setOpen(true)}
      >
        <SearchIcon
          aria-hidden='true'
          className='absolute start-1.5 top-1/2 -translate-y-1/2'
          size={16}
        />
        <span className='ms-4'>{placeholder}</span>
        <kbd className='pointer-events-none absolute end-[0.3rem] top-[0.3rem] hidden h-5 items-center gap-1 rounded border bg-muted px-1.5 font-mono text-[10px] font-medium opacity-100 select-none group-hover:bg-accent sm:flex'>
          <span className='text-xs'>⌘</span>K
        </kbd>
      </Button>

      <CommandDialog open={open} onOpenChange={setOpen}>
        <CommandInput placeholder='Search...' />
        <CommandList>
          <CommandEmpty>No results found.</CommandEmpty>
          <CommandGroup heading='Navigation'>
            {searchItems.map((item) => (
              <CommandItem
                key={item.label}
                onSelect={() => {
                  router.visit(item.href)
                  setOpen(false)
                }}
                className={url === item.href ? 'bg-accent' : ''}
              >
                <SearchIcon className='mr-2 size-4' />
                <span>{item.label}</span>
              </CommandItem>
            ))}
          </CommandGroup>
          <CommandGroup heading='Actions'>
            <CommandItem
              onSelect={() => {
                router.visit('/settings/profile')
                setOpen(false)
              }}
            >
              <span>Go to Settings</span>
            </CommandItem>
            <CommandItem
              onSelect={() => {
                router.post('/logout')
                setOpen(false)
              }}
            >
              <span>Log out</span>
            </CommandItem>
          </CommandGroup>
        </CommandList>
      </CommandDialog>
    </>
  )
}
