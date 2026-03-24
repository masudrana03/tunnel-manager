import { useState, useEffect, useRef } from 'react'

/**
 * Opens an SSE connection to stream tunnel logs for the given project.
 *
 * @param {number|null} projectId
 */
export function useLogStream(projectId) {
    const [lines, setLines] = useState([])
    const [connected, setConnected] = useState(false)
    const sourceRef = useRef(null)

    useEffect(() => {
        if (!projectId) return

        setLines([])

        const url = route('logs.stream', { project: projectId })
        const source = new EventSource(url)
        sourceRef.current = source

        source.onopen = () => setConnected(true)

        source.onmessage = (event) => {
            try {
                const { line } = JSON.parse(event.data)
                setLines((prev) => [...prev.slice(-999), line])
            } catch {
                // Ignore malformed events
            }
        }

        source.onerror = () => {
            setConnected(false)
            source.close()
        }

        return () => {
            source.close()
            setConnected(false)
        }
    }, [projectId])

    const clear = () => setLines([])

    return { lines, connected, clear }
}
