import { Search } from 'lucide-react'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'

export default function SearchBar({
    searchQuery,
    onSearchChange,
    selectedType,
    onTypeChange,
}) {
    return (
        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div className="relative flex-1">
                <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    placeholder="Search media by filename..."
                    value={searchQuery}
                    onChange={(e) => onSearchChange(e.target.value)}
                    className="pl-10"
                />
            </div>

            <div className="flex gap-2">
                <Button
                    variant={selectedType === 'all' ? 'default' : 'outline'}
                    size="sm"
                    onClick={() => onTypeChange('all')}
                >
                    All
                </Button>
                <Button
                    variant={selectedType === 'image' ? 'default' : 'outline'}
                    size="sm"
                    onClick={() => onTypeChange('image')}
                >
                    <Search className="mr-2 h-4 w-4" />
                    Images
                </Button>
                <Button
                    variant={selectedType === 'video' ? 'default' : 'outline'}
                    size="sm"
                    onClick={() => onTypeChange('video')}
                >
                    <Search className="mr-2 h-4 w-4" />
                    Videos
                </Button>
            </div>
        </div>
    )
}
