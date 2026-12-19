import { router, usePage } from '@inertiajs/react';
import { Bell } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

type Notice = {
    id: string;
    title: string;
    body: string;
    createdAt: string | null;
};

export function NotificationMenu() {
    const notifications = (usePage().props.notifications as Notice[] | undefined) ?? [];

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button variant="ghost" size="icon" className="relative" aria-label={`Notifications, ${notifications.length} unread`}>
                    <Bell />
                    {notifications.length > 0 ? (
                        <span className="bg-primary text-primary-foreground absolute -top-1 -right-1 flex size-4 items-center justify-center rounded-full text-[10px]">
                            {notifications.length}
                        </span>
                    ) : null}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-80">
                <DropdownMenuLabel>Notifications</DropdownMenuLabel>
                <DropdownMenuSeparator />
                {notifications.length === 0 ? (
                    <p className="text-muted-foreground px-2 py-3 text-sm">No unread notifications.</p>
                ) : (
                    notifications.map((notice) => (
                        <DropdownMenuItem
                            key={notice.id}
                            className="flex flex-col items-start gap-1"
                            onSelect={() => router.post(`/notifications/${notice.id}/read`)}
                        >
                            <span className="font-medium">{notice.title}</span>
                            <span className="text-muted-foreground text-xs">{notice.body}</span>
                            {notice.createdAt ? (
                                <span className="text-muted-foreground text-xs">{notice.createdAt}</span>
                            ) : null}
                        </DropdownMenuItem>
                    ))
                )}
                {notifications.length > 0 ? (
                    <>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem onSelect={() => router.post('/notifications/read-all')}>
                            Mark all as read
                        </DropdownMenuItem>
                    </>
                ) : null}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
