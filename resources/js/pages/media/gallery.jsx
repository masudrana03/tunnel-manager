import { useState, useEffect } from 'react'
import { router } from '@inertiajs/react'
import AppLayout from '@/layouts/app-layout'
import { Card } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Badge } from '@/components/ui/badge'
import { Alert, AlertDescription } from '@/components/ui/alert'
import SearchBar from '@/components/media/search-bar'
import ScanDialog from '@/components/media/scan-dialog'
import Lightbox from '@/components/media/lightbox'
import { Image, Video, Search, FolderOpen, RefreshCw, Loader2 } from 'lucide-react'
import { toast } from 'sonner'

export default function MediaGallery() {
    const [media, setMedia] = useState([])
    const [filteredMedia, setFilteredMedia] = useState([])
    const [loading, setLoading] = useState(false)
    const [searchQuery, setSearchQuery] = useState('')
    const [selectedType, setSelectedType] = useState('all')
    const [selectedMedia, setSelectedMedia] = useState(null)
    const [selectedIndex, setSelectedIndex] = useState(0)
    const [showScanDialog, setShowScanDialog] = useState(false)

    const loadMedia = async () => {
        setLoading(true)
        try {
            const response = await fetch(route('media.search'))
            const data = await response.json()
            setMedia(data)
            setFilteredMedia(data)
        } catch (error) {
            toast.error('Failed to load media')
        } finally {
            setLoading(false)
        }
    }

    useEffect(() => {
        loadMedia()
    }, [])

    useEffect(() => {
        let filtered = media

        if (searchQuery) {
            filtered = filtered.filter(item =>
                item.filename.toLowerCase().includes(searchQuery.toLowerCase())
            )
        }

        if (selectedType !== 'all') {
            filtered = filtered.filter(item => item.type === selectedType)
        }

        setFilteredMedia(filtered)
    }, [searchQuery, selectedType, media])

    const handleMediaClick = (item, index) => {
        setSelectedMedia(item)
        setSelectedIndex(index)
    }

    const handleNext = () => {
        if (selectedIndex < filteredMedia.length - 1) {
            setSelectedIndex(selectedIndex + 1)
            setSelectedMedia(filteredMedia[selectedIndex + 1])
        }
    }

    const handlePrevious = () => {
        if (selectedIndex > 0) {
            setSelectedIndex(selectedIndex - 1)
            setSelectedMedia(filteredMedia[selectedIndex - 1])
        }
    }

    const handleScanComplete = (results) => {
        toast.success(`Scanned ${results.count} media files`)
        loadMedia()
    }

    return (
        <AppLayout>
            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Media Gallery</h1>
                        <p className="text-muted-foreground">
                            Browse and search your photos and videos
                        </p>
                    </div>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            onClick={loadMedia}
                            disabled={loading}
                        >
                            {loading ? (
                                <Loader2 className="h-4 w-4 animate-spin" />
                            ) : (
                                <RefreshCw className="h-4 w-4" />
                            )}
                            Refresh
                        </Button>
                        <Button onClick={() => setShowScanDialog(true)}>
                            <FolderOpen className="mr-2 h-4 w-4" />
                            Scan Folders
                        </Button>
                    </div>
                </div>

                <SearchBar
                    searchQuery={searchQuery}
                    onSearchChange={setSearchQuery}
                    selectedType={selectedType}
                    onTypeChange={setSelectedType}
                />

                {loading ? (
                    <div className="flex items-center justify-center py-12">
                        <Loader2 className="h-8 w-8 animate-spin text-muted-foreground" />
                    </div>
                ) : filteredMedia.length === 0 ? (
                    <Alert>
                        <AlertDescription className="flex items-center gap-2">
                            <FolderOpen className="h-4 w-4" />
                            No media found. Click "Scan Folders" to add media.
                        </AlertDescription>
                    </Alert>
                ) : (
                    <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6">
                        {filteredMedia.map((item, index) => (
                            <Card
                                key={item.id}
                                className="group cursor-pointer overflow-hidden transition-all hover:ring-2 hover:ring-primary"
                                onClick={() => handleMediaClick(item, index)}
                            >
                                <div className="relative aspect-square bg-muted">
                                    {item.type === 'image' ? (
                                        <img
                                            src={route('media.thumbnail', {
                                                path: item.path,
                                                size: 200
                                            })}
                                            alt={item.filename}
                                            className="h-full w-full object-cover transition-transform group-hover:scale-105"
                                            loading="lazy"
                                        />
                                    ) : (
                                        <div className="flex h-full w-full items-center justify-center bg-muted">
                                            <Video className="h-12 w-12 text-muted-foreground" />
                                        </div>
                                    )}
                                    <div className="absolute right-2 top-2">
                                        <Badge
                                            variant="secondary"
                                            className="text-xs"
                                        >
                                            {item.type === 'image' ? (
                                                <Image className="mr-1 h-3 w-3" />
                                            ) : (
                                                <Video className="mr-1 h-3 w-3" />
                                            )}
                                        </Badge>
                                    </div>
                                </div>
                                <div className="p-2">
                                    <p className="truncate text-xs font-medium">
                                        {item.filename}
                                    </p>
                                    {item.taken_at && (
                                        <p className="text-muted-foreground text-xs">
                                            {new Date(item.taken_at).toLocaleDateString()}
                                        </p>
                                    )}
                                </div>
                            </Card>
                        ))}
                    </div>
                )}

                {selectedMedia && (
                    <Lightbox
                        media={selectedMedia}
                        allMedia={filteredMedia}
                        currentIndex={selectedIndex}
                        onNext={handleNext}
                        onPrevious={handlePrevious}
                        onClose={() => setSelectedMedia(null)}
                    />
                )}

                {showScanDialog && (
                    <ScanDialog
                        open={showScanDialog}
                        onOpenChange={setShowScanDialog}
                        onComplete={handleScanComplete}
                    />
                )}
            </div>
        </AppLayout>
    )
}
