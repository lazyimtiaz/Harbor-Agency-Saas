export function EmptyState({ title, body }: { title: string; body: string }) {
    return (
        <div className="rounded-xl border border-dashed p-6">
            <p className="font-medium">{title}</p>
            <p className="text-muted-foreground mt-1 text-sm">{body}</p>
        </div>
    );
}
