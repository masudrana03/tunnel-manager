import { useState } from 'react'
import { Fragment } from 'react'
import { format } from 'date-fns'
import {
    ArrowLeft,
    Edit,
    ImagePlus,
    MessagesSquare,
    MoreVertical,
    Paperclip,
    Phone,
    Plus,
    Search as SearchIcon,
    Send,
    Video,
} from 'lucide-react'
import { cn } from '@/lib/utils'
import AppLayout from '@/layouts/app-layout'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { Button } from '@/components/ui/button'
import { ScrollArea } from '@/components/ui/scroll-area'
import { Separator } from '@/components/ui/separator'
import { conversations } from '@/data/conversations'

export default function ChatsPage() {
    const [search, setSearch] = useState('')
    const [selectedUser, setSelectedUser] = useState(null)
    const [mobileSelectedUser, setMobileSelectedUser] = useState(null)
    const [message, setMessage] = useState('')

    const filteredChatList = conversations.filter(({ fullName }) =>
        fullName.toLowerCase().includes(search.trim().toLowerCase()),
    )

    const currentMessages = selectedUser?.messages.reduce((acc, obj) => {
        const key = format(new Date(obj.timestamp), 'd MMM, yyyy')
        if (!acc[key]) { acc[key] = [] }
        acc[key].push(obj)
        return acc
    }, {})

    return (
        <AppLayout>
            <div className='flex h-[calc(100vh-3.5rem)]'>
                <section className='flex w-full flex-col p-4 sm:p-6 lg:flex-row lg:gap-6'>
                    {/* Left Pane */}
                    <div className='flex w-full flex-col gap-2 lg:w-72 xl:w-80'>
                        <div className='sticky top-0 z-10 bg-background pb-3'>
                            <div className='flex items-center justify-between py-2'>
                                <div className='flex gap-2 items-center'>
                                    <h1 className='text-2xl font-bold'>Inbox</h1>
                                    <MessagesSquare size={20} />
                                </div>
                                <Button size='icon' variant='ghost' className='rounded-lg'>
                                    <Edit size={24} className='stroke-muted-foreground' />
                                </Button>
                            </div>
                            <label
                                className={cn(
                                    'flex h-10 w-full items-center rounded-md border border-border ps-2',
                                    'focus-within:ring-1 focus-within:ring-ring focus-within:outline-hidden',
                                )}
                            >
                                <SearchIcon size={15} className='me-2 stroke-slate-500' />
                                <span className='sr-only'>Search</span>
                                <input
                                    type='text'
                                    className='w-full flex-1 bg-inherit text-sm focus-visible:outline-hidden'
                                    placeholder='Search chat...'
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                />
                            </label>
                        </div>

                        <ScrollArea className='-mx-3 h-full overflow-scroll p-3'>
                            {filteredChatList.map((chatUsr) => {
                                const { id, username, messages, fullName, title } = chatUsr
                                const lastConvo = messages[0]
                                const lastMsg =
                                    lastConvo.sender === 'You'
                                        ? `You: ${lastConvo.message}`
                                        : lastConvo.message
                                return (
                                    <Fragment key={id}>
                                        <button
                                            type='button'
                                            className={cn(
                                                'group hover:bg-accent hover:text-accent-foreground',
                                                'flex w-full rounded-md px-2 py-2 text-start text-sm',
                                                selectedUser?.id === id && 'sm:bg-muted',
                                            )}
                                            onClick={() => {
                                                setSelectedUser(chatUsr)
                                                setMobileSelectedUser(chatUsr)
                                            }}
                                        >
                                            <div className='flex gap-2'>
                                                <Avatar>
                                                    <AvatarFallback>
                                                        {fullName.slice(0, 2).toUpperCase()}
                                                    </AvatarFallback>
                                                </Avatar>
                                                <div>
                                                    <span className='col-start-2 row-span-2 font-medium'>
                                                        {fullName}
                                                    </span>
                                                    <span className='col-start-2 row-span-2 row-start-2 line-clamp-1 text-ellipsis text-muted-foreground group-hover:text-accent-foreground/90'>
                                                        {lastMsg}
                                                    </span>
                                                </div>
                                            </div>
                                        </button>
                                        <Separator className='my-1' />
                                    </Fragment>
                                )
                            })}
                        </ScrollArea>
                    </div>

                    {/* Right Pane */}
                    {selectedUser ? (
                        <div
                            className={cn(
                                'absolute inset-0 start-full z-50 hidden w-full flex-1 flex-col border bg-background shadow-xs',
                                'sm:static sm:z-auto sm:flex sm:rounded-md',
                                mobileSelectedUser && 'start-0 flex',
                            )}
                        >
                            {/* Conversation Header */}
                            <div className='mb-1 flex flex-none justify-between bg-card p-4 shadow-lg sm:rounded-t-md'>
                                <div className='flex gap-3'>
                                    <Button
                                        size='icon'
                                        variant='ghost'
                                        className='-ms-2 h-full sm:hidden'
                                        onClick={() => setMobileSelectedUser(null)}
                                    >
                                        <ArrowLeft className='rtl:rotate-180' />
                                    </Button>
                                    <div className='flex items-center gap-2 lg:gap-4'>
                                        <Avatar className='size-9 lg:size-11'>
                                            <AvatarFallback>
                                                {selectedUser.fullName.slice(0, 2).toUpperCase()}
                                            </AvatarFallback>
                                        </Avatar>
                                        <div>
                                            <span className='col-start-2 row-span-2 text-sm font-medium lg:text-base'>
                                                {selectedUser.fullName}
                                            </span>
                                            <span className='col-start-2 row-span-2 row-start-2 line-clamp-1 block max-w-32 text-nowrap text-xs text-ellipsis text-muted-foreground lg:max-w-none lg:text-sm'>
                                                {selectedUser.title}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div className='-me-1 flex items-center gap-1 lg:gap-2'>
                                    <Button
                                        size='icon'
                                        variant='ghost'
                                        className='hidden size-8 rounded-full sm:inline-flex lg:size-10'
                                    >
                                        <Video size={22} className='stroke-muted-foreground' />
                                    </Button>
                                    <Button
                                        size='icon'
                                        variant='ghost'
                                        className='hidden size-8 rounded-full sm:inline-flex lg:size-10'
                                    >
                                        <Phone size={22} className='stroke-muted-foreground' />
                                    </Button>
                                    <Button size='icon' variant='ghost' className='h-10 rounded-md'>
                                        <MoreVertical className='stroke-muted-foreground sm:size-5' />
                                    </Button>
                                </div>
                            </div>

                            {/* Messages */}
                            <div className='flex flex-1 flex-col gap-2 rounded-md px-4 pt-0 pb-4'>
                                <div className='flex size-full flex-1'>
                                    <div className='relative -me-4 flex flex-1 flex-col overflow-y-hidden'>
                                        <div className='flex h-40 w-full grow flex-col-reverse justify-start gap-4 overflow-y-auto py-2 pe-4 pb-4'>
                                            {currentMessages &&
                                                Object.keys(currentMessages).map((key) => (
                                                    <Fragment key={key}>
                                                        {currentMessages[key].map((msg, index) => (
                                                            <div
                                                                key={`${msg.sender}-${index}`}
                                                                className={cn(
                                                                    'chat-box max-w-72 px-3 py-2 shadow-lg',
                                                                    msg.sender === 'You'
                                                                        ? 'self-end rounded-[16px_16px_0_16px] bg-primary/90 text-primary-foreground/75'
                                                                        : 'self-start rounded-[16px_16px_16px_0] bg-muted',
                                                                )}
                                                            >
                                                                {msg.message}{' '}
                                                                <span
                                                                    className={cn(
                                                                        'mt-1 block text-xs font-light text-foreground/75 italic',
                                                                        msg.sender === 'You' &&
                                                                            'text-end text-primary-foreground/85',
                                                                    )}
                                                                >
                                                                    {format(new Date(msg.timestamp), 'h:mm a')}
                                                                </span>
                                                            </div>
                                                        ))}
                                                        <div className='text-center text-xs text-muted-foreground'>{key}</div>
                                                    </Fragment>
                                                ))}
                                        </div>
                                    </div>
                                </div>
                                <form
                                    className='flex w-full flex-none gap-2'
                                    onSubmit={(e) => {
                                        e.preventDefault()
                                        setMessage('')
                                    }}
                                >
                                    <div className='flex flex-1 items-center gap-2 rounded-md border border-input bg-card px-2 py-1 focus-within:ring-1 focus-within:ring-ring focus-within:outline-hidden lg:gap-4'>
                                        <div className='space-x-1'>
                                            <Button size='icon' type='button' variant='ghost' className='h-8 rounded-md'>
                                                <Plus size={20} className='stroke-muted-foreground' />
                                            </Button>
                                            <Button
                                                size='icon'
                                                type='button'
                                                variant='ghost'
                                                className='hidden h-8 rounded-md lg:inline-flex'
                                            >
                                                <ImagePlus size={20} className='stroke-muted-foreground' />
                                            </Button>
                                            <Button
                                                size='icon'
                                                type='button'
                                                variant='ghost'
                                                className='hidden h-8 rounded-md lg:inline-flex'
                                            >
                                                <Paperclip size={20} className='stroke-muted-foreground' />
                                            </Button>
                                        </div>
                                        <label className='flex-1'>
                                            <span className='sr-only'>Chat Text Box</span>
                                            <input
                                                type='text'
                                                placeholder='Type your messages...'
                                                className='h-8 w-full bg-inherit focus-visible:outline-hidden'
                                                value={message}
                                                onChange={(e) => setMessage(e.target.value)}
                                            />
                                        </label>
                                        <Button variant='ghost' size='icon' type='submit' className='hidden sm:inline-flex'>
                                            <Send size={20} />
                                        </Button>
                                    </div>
                                    <Button type='submit' className='h-full sm:hidden'>
                                        <Send size={18} /> Send
                                    </Button>
                                </form>
                            </div>
                        </div>
                    ) : (
                        <div className='absolute inset-0 start-full z-50 hidden w-full flex-1 flex-col items-center justify-center rounded-md border bg-card shadow-xs sm:static sm:z-auto sm:flex'>
                            <div className='flex flex-col items-center space-y-6'>
                                <div className='flex size-16 items-center justify-center rounded-full border-2 border-border'>
                                    <MessagesSquare className='size-8' />
                                </div>
                                <div className='space-y-2 text-center'>
                                    <h1 className='text-xl font-semibold'>Your messages</h1>
                                    <p className='text-sm text-muted-foreground'>
                                        Send a message to start a chat.
                                    </p>
                                </div>
                            </div>
                        </div>
                    )}
                </section>
            </div>
        </AppLayout>
    )
}
