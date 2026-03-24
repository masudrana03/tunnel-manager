import AppLayout from '@/layouts/app-layout'
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from '@/components/ui/accordion'

const faqs = [
    {
        question: 'How do I reset my password?',
        answer:
            'You can reset your password from the Settings > Password page. Enter your current password and then choose a new one.',
    },
    {
        question: 'How do I invite new team members?',
        answer:
            'Navigate to the Users page and click the "Invite User" button. Enter the email address of the person you want to invite and they will receive an email with instructions.',
    },
    {
        question: 'How do I enable two-factor authentication?',
        answer:
            'Go to Settings > Two-Factor Auth. You can enable 2FA using an authenticator app like Google Authenticator or Authy.',
    },
    {
        question: 'How do I connect an app integration?',
        answer:
            'Visit the Apps page and browse the available integrations. Click "Connect" next to the app you want to integrate with your account.',
    },
    {
        question: 'How do I change the dashboard theme?',
        answer:
            'Go to Settings > Appearance. You can choose between light and dark themes. Your preference will be saved automatically.',
    },
    {
        question: 'How do I manage notification preferences?',
        answer:
            'Navigate to Settings > Notifications to configure which types of emails and alerts you want to receive.',
    },
    {
        question: 'How do I export my data?',
        answer:
            'Use the "Download" button on the Dashboard page to export your data. For table data like users and tasks, use the column options to customize your view.',
    },
    {
        question: 'How do I delete my account?',
        answer:
            'Account deletion can be requested from the Settings > Profile page. This action is irreversible, so please make sure you have backed up any important data.',
    },
]

export default function HelpCenterPage() {
    return (
        <AppLayout>
            <div className='flex flex-col gap-6 p-6'>
                <div>
                    <h1 className='text-2xl font-bold tracking-tight'>Help Center</h1>
                    <p className='text-muted-foreground'>
                        Find answers to commonly asked questions below.
                    </p>
                </div>

                <div className='grid gap-6 lg:grid-cols-3'>
                    <div className='lg:col-span-2'>
                        <h2 className='mb-4 text-lg font-semibold'>Frequently Asked Questions</h2>
                        <Accordion type='single' collapsible className='w-full'>
                            {faqs.map((faq, index) => (
                                <AccordionItem key={index} value={`item-${index}`}>
                                    <AccordionTrigger className='text-left'>
                                        {faq.question}
                                    </AccordionTrigger>
                                    <AccordionContent className='text-muted-foreground'>
                                        {faq.answer}
                                    </AccordionContent>
                                </AccordionItem>
                            ))}
                        </Accordion>
                    </div>

                    <div className='space-y-4'>
                        <div className='rounded-lg border p-4'>
                            <h3 className='mb-2 font-semibold'>Contact Support</h3>
                            <p className='text-sm text-muted-foreground'>
                                Can&apos;t find what you&apos;re looking for? Our support team is here to help.
                            </p>
                            <a
                                href='mailto:support@example.com'
                                className='mt-3 inline-block text-sm font-medium text-primary hover:underline'
                            >
                                support@example.com
                            </a>
                        </div>
                        <div className='rounded-lg border p-4'>
                            <h3 className='mb-2 font-semibold'>Documentation</h3>
                            <p className='text-sm text-muted-foreground'>
                                Read the full documentation for in-depth guides and API references.
                            </p>
                        </div>
                        <div className='rounded-lg border p-4'>
                            <h3 className='mb-2 font-semibold'>Community</h3>
                            <p className='text-sm text-muted-foreground'>
                                Join our community forum to connect with other users and share tips.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    )
}
