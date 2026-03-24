export const conversations = [
    {
        id: 1,
        fullName: 'Alice Johnson',
        username: 'alice',
        profile: null,
        title: 'Software Engineer',
        messages: [
            { sender: 'Alice Johnson', message: 'Hey, how are you doing?', timestamp: '2024-01-15T10:30:00' },
            { sender: 'You', message: "I'm doing great, thanks for asking!", timestamp: '2024-01-15T10:31:00' },
            { sender: 'Alice Johnson', message: 'Have you had a chance to review the PR?', timestamp: '2024-01-15T10:32:00' },
            { sender: 'You', message: 'Yes, left some comments. Looks good overall!', timestamp: '2024-01-15T10:35:00' },
        ],
    },
    {
        id: 2,
        fullName: 'Bob Martinez',
        username: 'bob',
        profile: null,
        title: 'Product Manager',
        messages: [
            { sender: 'You', message: 'Can we schedule a sync for tomorrow?', timestamp: '2024-01-14T15:00:00' },
            { sender: 'Bob Martinez', message: 'Sure! 10am works for me.', timestamp: '2024-01-14T15:05:00' },
            { sender: 'You', message: 'Perfect, see you then!', timestamp: '2024-01-14T15:06:00' },
        ],
    },
    {
        id: 3,
        fullName: 'Carol White',
        username: 'carol',
        profile: null,
        title: 'Designer',
        messages: [
            { sender: 'Carol White', message: 'The new mockups are ready for review.', timestamp: '2024-01-13T09:00:00' },
            { sender: 'You', message: 'Great! I will take a look this afternoon.', timestamp: '2024-01-13T09:30:00' },
        ],
    },
    {
        id: 4,
        fullName: 'David Chen',
        username: 'david',
        profile: null,
        title: 'DevOps Engineer',
        messages: [
            { sender: 'David Chen', message: 'Deployment pipeline is ready.', timestamp: '2024-01-12T14:00:00' },
            { sender: 'You', message: 'Awesome work! Approving now.', timestamp: '2024-01-12T14:15:00' },
        ],
    },
    {
        id: 5,
        fullName: 'Eva Kowalski',
        username: 'eva',
        profile: null,
        title: 'QA Engineer',
        messages: [
            { sender: 'Eva Kowalski', message: 'Found 3 bugs in the new release.', timestamp: '2024-01-11T11:00:00' },
            { sender: 'You', message: 'Thanks for catching those. Will fix ASAP.', timestamp: '2024-01-11T11:10:00' },
        ],
    },
]
