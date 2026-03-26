import React from 'react'

export default function TunnelManagerLogo({ className = '' }) {
    return (
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            className={className}
            xmlns="http://www.w3.org/2000/svg"
        >
            {/* Tunnel/mountain shape */}
            <path d="M4 18c0-4 3-9 8-9s8 5 8 9" />
            <path d="M12 9V4" />
            <path d="M8 4h8" />
            {/* Tunnel opening */}
            <ellipse cx="12" cy="18" rx="6" ry="3" />
            {/* Connection nodes */}
            <circle cx="6" cy="12" r="1.5" fill="currentColor" />
            <circle cx="18" cy="12" r="1.5" fill="currentColor" />
        </svg>
    )
}
