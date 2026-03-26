import { useState, useEffect } from 'react'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { X, ChevronLeft, ChevronRight, Download, Image as ImageIcon, Video } from 'lucide-react'

export default function Lightbox({
    media,
    allMedia,
    currentIndex,
    onNext,
    onPrevious,
    onClose,
}) {
    const [imageSrc, setImageSrc] = useState(null)
    const [loading, setLoading] = useState(true)

    useEffect(() => {
        setLoading(true)
        if (media.type === 'image') {
            setImageSrc(route('media.serve', { path: media.path }))
            setLoading(false)
        } else {
            setImageSrc(null)
            setLoading(false)
        }
    }, [media])

    useEffect(() => {
        const handleKey = (e) => {
            if (e.key === 'Escape') onClose()
            if (e.key === 'ArrowRight') onNext()
            if (e.key === 'ArrowLeft') onPrevious()
        }
        window.addEventListener('keydown', handleKey)
        return () => window.removeEventListener('keydown', handleKey)
    }, [onClose, onNext, onPrevious])

    const handleDownload = async () => {
        try {
            const response = await fetch(media.path)
            const blob = await response.blob()
            const url = window.URL.createObjectURL(blob)
            const a = document.createElement('a')
            a.href = url
            a.download = media.filename
            document.body.appendChild(a)
            a.click()
            document.body.removeChild(a)
            window.URL.revokeObjectURL(url)
        } catch (error) {
            console.error('Download failed:', error)
        }
    }

    if (!media) return null

    return (
        <div className="fixed inset-0 z-50 flex flex-col bg-black">
            {/* Top bar */}
            <div className="flex shrink-0 items-center justify-between bg-black/80 px-4 py-3 backdrop-blur">
                <div className="flex items-center gap-2">
                    <Badge variant="secondary">
                        {media.type === 'image' ? (
                            <ImageIcon className="mr-1 h-3 w-3" />
                        ) : (
                            <Video className="mr-1 h-3 w-3" />
                        )}
                        {media.type}
                    </Badge>
                    <Badge variant="outline" className="text-white border-white/30">
                        {media.extension.toUpperCase()}
                    </Badge>
                    {media.width && media.height && (
                        <Badge variant="outline" className="text-white border-white/30">
                            {media.width} × {media.height}
                        </Badge>
                    )}
                    <span className="text-sm text-white/70 ml-2">{media.filename}</span>
                </div>
                <div className="flex gap-2">
                    <Button variant="secondary" size="icon" onClick={handleDownload}>
                        <Download className="h-4 w-4" />
                    </Button>
                    <Button variant="secondary" size="icon" onClick={onClose}>
                        <X className="h-4 w-4" />
                    </Button>
                </div>
            </div>

            {/* Image area */}
            <div className="relative flex flex-1 items-center justify-center overflow-hidden">
                {currentIndex > 0 && (
                    <Button
                        variant="secondary"
                        size="icon"
                        className="absolute left-4 z-10"
                        onClick={onPrevious}
                    >
                        <ChevronLeft className="h-4 w-4" />
                    </Button>
                )}

                {loading ? (
                    <div className="text-white">Loading...</div>
                ) : media.type === 'image' ? (
                    <img
                        src={imageSrc}
                        alt={media.filename}
                        className="h-full w-full object-contain"
                    />
                ) : (
                    <video
                        src={media.path}
                        controls
                        className="h-full w-full object-contain"
                    >
                        Your browser does not support video playback.
                    </video>
                )}

                {currentIndex < allMedia.length - 1 && (
                    <Button
                        variant="secondary"
                        size="icon"
                        className="absolute right-4 z-10"
                        onClick={onNext}
                    >
                        <ChevronRight className="h-4 w-4" />
                    </Button>
                )}
            </div>

            {/* Bottom metadata bar */}
            <div className="shrink-0 bg-black/80 px-4 py-3 backdrop-blur">
                <p className="text-sm text-white/60">{media.directory}</p>
                <div className="flex items-center gap-4 text-sm text-white/50">
                    {media.taken_at && (
                        <span>{new Date(media.taken_at).toLocaleString()}</span>
                    )}
                    <span>Size: {(media.size / 1024 / 1024).toFixed(2)} MB</span>
                </div>
            </div>
        </div>
    )
}
