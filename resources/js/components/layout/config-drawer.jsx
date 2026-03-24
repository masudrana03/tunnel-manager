import { RotateCcw, Settings } from 'lucide-react'
import { cn } from '@/lib/utils'
import { useLayoutStore } from '@/stores/layout-store'
import { useThemeStore } from '@/stores/theme-store'
import { Button } from '@/components/ui/button'
import {
  Sheet,
  SheetContent,
  SheetDescription,
  SheetFooter,
  SheetHeader,
  SheetTitle,
  SheetTrigger,
} from '@/components/ui/sheet'
import { useSidebar } from '@/components/ui/sidebar'
import { Label } from '@/components/ui/label'

export function ConfigDrawer() {
  const { setOpen } = useSidebar()
  const { resetLayout } = useLayoutStore()
  const { resetTheme } = useThemeStore()

  const handleReset = () => {
    setOpen(true)
    resetTheme()
    resetLayout()
  }

  return (
    <Sheet>
      <SheetTrigger asChild>
        <Button
          size='icon'
          variant='ghost'
          aria-label='Open theme settings'
          aria-describedby='config-drawer-description'
          className='rounded-full'
        >
          <Settings aria-hidden='true' />
        </Button>
      </SheetTrigger>
      <SheetContent className='flex flex-col'>
        <SheetHeader className='pb-0 text-start'>
          <SheetTitle>Theme Settings</SheetTitle>
          <SheetDescription id='config-drawer-description'>
            Adjust the appearance and layout to suit your preferences.
          </SheetDescription>
        </SheetHeader>
        <div className='space-y-6 overflow-y-auto px-4 py-4'>
          <ThemeConfig />
          <LayoutConfig />
        </div>
        <SheetFooter className='gap-2'>
          <Button
            variant='destructive'
            onClick={handleReset}
            aria-label='Reset all settings to default values'
          >
            <RotateCcw className='mr-2 size-4' />
            Reset
          </Button>
        </SheetFooter>
      </SheetContent>
    </Sheet>
  )
}

function ThemeConfig() {
  const { theme, setTheme } = useThemeStore()
  return (
    <div>
      <Label className='mb-3 text-sm font-semibold text-muted-foreground'>Theme</Label>
      <div className='grid grid-cols-3 gap-2'>
        {['system', 'light', 'dark'].map((t) => (
          <button
            key={t}
            onClick={() => setTheme(t)}
            className={cn(
              'flex flex-col items-center justify-center rounded-md border-2 p-3 transition-all',
              'hover:bg-accent hover:text-accent-foreground',
              theme === t
                ? 'border-primary bg-primary text-primary-foreground'
                : 'border-muted-foreground/20'
            )}
          >
            <span className='text-sm font-medium capitalize'>{t}</span>
          </button>
        ))}
      </div>
    </div>
  )
}

function LayoutConfig() {
  const { collapsible, setCollapsible, variant, setVariant } = useLayoutStore()
  return (
    <div>
      <Label className='mb-3 text-sm font-semibold text-muted-foreground'>Sidebar</Label>
      <div className='grid grid-cols-3 gap-2'>
        {['inset', 'floating', 'sidebar'].map((v) => (
          <button
            key={v}
            onClick={() => setVariant(v)}
            className={cn(
              'flex flex-col items-center justify-center rounded-md border-2 p-3 transition-all',
              'hover:bg-accent hover:text-accent-foreground',
              variant === v
                ? 'border-primary bg-primary text-primary-foreground'
                : 'border-muted-foreground/20'
            )}
          >
            <span className='text-sm font-medium capitalize'>{v}</span>
          </button>
        ))}
      </div>
    </div>
  )
}
