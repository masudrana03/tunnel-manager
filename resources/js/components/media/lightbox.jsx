import { useState, useEffect } from 'react'
import {
    Dialog,
    DialogContent,
} from '@/components/ui/dialog'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent } from '@/components/ui/card'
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
            // Load full-size image
            fetch(route('media.view', { path: media.path }))
                .then(res => res.json())
                .then(data => {
                    // For now, use thumbnail - in production you'd load the actual image
                    setImageSrc(route('media.thumbnail', {
                        path: media.path,
                        size: 800
                    }))
                    setLoading(false)
                })
        } else {
            setImageSrc(null)
            setLoading(false)
        }
    }, [media])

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

    return (
        <Dialog open={!!media} onOpenChange={() => onClose()}>
            <DialogContent className="max-h-screen max-w-4xl overflow-hidden p-0">
                <div className="relative">
                    {/* Header */}
                    <div className="absolute right-0 top-0 z-10 flex gap-2 p-4">
                        <Button
                            variant="secondary"
                            size="icon"
                            onClick={handleDownload}
                        >
                            <Download className="h-4 w-4" />
                        </Button>
                        <Button
                            variant="secondary"
                            size="icon"
                            onClick={onClose}
                        >
                            <X className="h-4 w-4" />
                        </Button>
                    </div>

                    {/* Navigation */}
                    {currentIndex > 0 && (
                        <Button
                            variant="secondary"
                            size="icon"
                            className="absolute left-2 top-1/2 -translate-y-1/2 z-10"
                            onClick={onPrevious}
                        >
                            <ChevronLeft className="h-4 w-4" />
                        </Button>
                    )}
                    {currentIndex < allMedia.length - 1 && (
                        <Button
                            variant="secondary"
                            size="icon"
                            className="absolute right-2 top-1/2 -translate-y-1/2 z-10"
                            onClick={onNext}
                        >
                            <ChevronRight className="h-4 w-4" />
                        </Button>
                    )}

                    {/* Media Content */}
                    <div className="flex items-center justify-center bg-black p-8">
                        {loading ? (
                            <div className="text-white">Loading...</div>
                        ) : media.type === 'image' ? (
                            <img
                                src={imageSrc}
                                alt={media.filename}
                                className="max-h-[70vh] max-w-full object-contain"
                            />
                        ) : (
                            <div className="flex aspect-video items-center justify-center">
                                <video
                                    src={media.path}
                                    controls
                                    className="max-h-[70vh] max-w-full"
                                >
                                    Your browser does not support video playback.
                                </video>
                            </div>
                        )}
                    </div>

                    {/* Footer with metadata */}
                    <div className="border-t bg-background p-4">
                        <div className="flex items-start justify-between">
                            <div className="flex-1">
                                <div className="mb-2 flex items-center gap-2">
                                    <Badge variant="secondary">
                                        {media.type === 'image' ? (
                                            <ImageIcon className="mr-1 h-3 w-3" />
                                        ) : (
                                            <Video className="mr-1 h-3 w-3" />
                                        )}
                                        {media.type}
                                    </Badge>
                                    <Badge variant="outline">
                                        {media.extension.toUpperCase()}
                                    </Badge>
                                    {media.width && media.height && (
                                        <Badge variant="outline">
                                            {media.width} × {media.height}
                                        </Badge>
                                    )}
                                </div>
                                <h3 className="font-semibold">{media.filename}</h3>
                                <p className="text-sm text-muted-foreground">
                                    {media.directory}
                                </p>
                                {media.taken_at && (
                                    <p className="text-sm text-muted-foreground">
                                        Taken: {new Date(media.taken_at).toLocaleString()}
                                    </p>
                                )}
                                <p className="text-sm text-muted-foreground">
                                    Size: {(media.size / 1024 / 1024).toFixed(2)} MB
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    )
}
