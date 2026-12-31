import { Head, Link, useForm } from '@inertiajs/react';
import { useState, type FormEvent, type ReactNode } from 'react';
import { adminUrl, t } from '@imajiner/admin-sdk';
import {
    Badge, Button, Card, CardContent, CardHeader, CardTitle, Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle,
    Input, Label, PageHeader, Select, SelectContent, SelectItem, SelectTrigger, SelectValue, Table, TableBody, TableCell, TableHead, TableHeader, TableRow,
    Textarea, useBreadcrumbs,
} from '@imajiner/admin-sdk/ui';

type Stock = { id: number; title: string; product: string | null; variant: string; sku: string | null; location: string; quantity: number };
type Movement = { id: number; when: string; change: string; after: number; reason: string; order: string | null; orderHref: string | null; note: string | null };
type Choices = Record<string, string>;
type Props = { stock: Stock; movements: Movement[]; canUpdate: boolean; modes: Choices; reasons: Choices; destinations: { id: number; name: string }[] };
type Page = { props: Record<string, unknown> };

const failure = (page: Page) => (page.props.flash as { error?: string } | undefined)?.error ?? '';
const said = (choices: Choices): Choices => Object.fromEntries(Object.entries(choices).map(([value, label]) => [value, t(label)]));

/** What one location has of one variant, to read; its buttons are the actions of the list, on the same addresses. */
export default function StockPage({ stock, movements, canUpdate, modes, reasons, destinations }: Props) {
    const list = adminUrl('locations/stock');
    const actions = `${list}/${stock.id}/actions`;
    useBreadcrumbs([{ label: t('Stock at locations'), href: list }, { label: stock.title }]);
    const [asking, setAsking] = useState<'adjust' | 'transfer' | null>(null);
    const close = () => setAsking(null);

    return (
        <div className="locations-page">
            <Head title={stock.title} />
            <PageHeader
                title={stock.title}
                back={{ href: list, label: t('Back to :resource', { resource: t('Stock at locations').toLowerCase() }) }}
                actions={canUpdate && destinations.length > 0 && <Button variant="outline" onClick={() => setAsking('transfer')}>{t('Transfer stock')}</Button>}
                primary={canUpdate && <Button onClick={() => setAsking('adjust')}>{t('Adjust stock')}</Button>}
            />

            <Card>
                <CardContent>
                    <dl className="locations-facts">
                        <Fact label={t('Product')}>{stock.product}</Fact>
                        <Fact label={t('Variant')}>{stock.variant}</Fact>
                        <Fact label={t('SKU')}>{stock.sku}</Fact>
                        <Fact label={t('Location')}>{stock.location}</Fact>
                        <Fact label={t('Stock')}>{String(stock.quantity)}</Fact>
                    </dl>
                </CardContent>
            </Card>

            <Card className="locations-movements">
                <CardHeader><CardTitle>{t('Latest stock movements')}</CardTitle></CardHeader>
                <Movements movements={movements} />
            </Card>

            {asking === 'adjust' && <AdjustDialog url={`${actions}/adjust`} stock={stock} modes={said(modes)} reasons={said(reasons)} onClose={close} />}
            {asking === 'transfer' && <TransferDialog url={`${actions}/transfer`} stock={stock} destinations={destinations} onClose={close} />}
        </div>
    );
}

function Movements({ movements }: { movements: Movement[] }) {
    const columns = [t('When'), t('Stock change'), t('Stock after'), t('Reason'), t('Order number'), t('Note')];

    return (
        <Table className="sunrice-resource-table" role="table">
            <TableHeader role="rowgroup">
                <TableRow role="row">{columns.map((label) => <TableHead key={label} role="columnheader" data-col="plain">{label}</TableHead>)}</TableRow>
            </TableHeader>
            <TableBody role="rowgroup">
                {movements.map((movement) => (
                    <TableRow key={movement.id} role="row">
                        <TableCell role="cell" data-col="title">{movement.when}</TableCell>
                        <TableCell role="cell" data-col="field" data-label={columns[1]}>{movement.change}</TableCell>
                        <TableCell role="cell" data-col="field" data-label={columns[2]}>{movement.after}</TableCell>
                        <TableCell role="cell" data-col="field" data-label={columns[3]}><Badge variant="secondary">{movement.reason}</Badge></TableCell>
                        <TableCell role="cell" data-col="field" data-label={columns[4]}>
                            {movement.orderHref ? <Link href={movement.orderHref} className="locations-link">{movement.order}</Link> : movement.order ?? '—'}
                        </TableCell>
                        <TableCell role="cell" data-col="field" data-label={columns[5]} className="locations-note">{movement.note ?? '—'}</TableCell>
                    </TableRow>
                ))}
                {movements.length === 0 && (
                    <TableRow role="row"><TableCell role="cell" data-col="empty" colSpan={columns.length} className="locations-empty">{t('No changes yet.')}</TableCell></TableRow>
                )}
            </TableBody>
        </Table>
    );
}

function AdjustDialog({ url, stock, modes, reasons, onClose }: { url: string; stock: Stock; modes: Choices; reasons: Choices; onClose: () => void }) {
    const form = useForm({ mode: 'add', quantity: '', reason: 'manual', note: '' });

    return (
        <FormDialog title={t('Adjust stock')} stock={stock} form={form} url={url} onClose={onClose}>
            <Choose id="stock-mode" label={t('Stock change')} choices={modes} value={form.data.mode} error={form.errors.mode} onChange={(value) => form.setData('mode', value)} />
            <Quantity value={form.data.quantity} error={form.errors.quantity} onChange={(value) => form.setData('quantity', value)} />
            <Choose id="stock-reason" label={t('Reason')} choices={reasons} value={form.data.reason} error={form.errors.reason} onChange={(value) => form.setData('reason', value)} />
            <Note label={t('Note (optional)')} value={form.data.note} error={form.errors.note} onChange={(value) => form.setData('note', value)} />
        </FormDialog>
    );
}

function TransferDialog({ url, stock, destinations, onClose }: { url: string; stock: Stock; destinations: Props['destinations']; onClose: () => void }) {
    const form = useForm({ to: '', quantity: '', note: '' });
    const choices = Object.fromEntries(destinations.map((location) => [String(location.id), location.name]));

    return (
        <FormDialog title={t('Transfer stock')} stock={stock} form={form} url={url} onClose={onClose}>
            <Choose id="stock-to" label={t('To location')} choices={choices} value={form.data.to} error={form.errors.to} onChange={(value) => form.setData('to', value)} />
            <Quantity value={form.data.quantity} error={form.errors.quantity} onChange={(value) => form.setData('quantity', value)} />
            <Note label={t('Reason (optional)')} value={form.data.note} error={form.errors.note} onChange={(value) => form.setData('note', value)} />
        </FormDialog>
    );
}

type Form = { isDirty: boolean; processing: boolean; post: (url: string, options: { preserveScroll: boolean; onSuccess: (page: Page) => void }) => void };

/** Stays open, saying why, when the change is refused. */
function FormDialog({ title, stock, form, url, onClose, children }: { title: string; stock: Stock; form: Form; url: string; onClose: () => void; children: ReactNode }) {
    const [error, setError] = useState('');
    const submit = (event: FormEvent) => {
        event.preventDefault();
        setError('');
        form.post(url, { preserveScroll: true, onSuccess: (page) => (failure(page) === '' ? onClose() : setError(failure(page))) });
    };

    return (
        <Dialog open dirty={form.isDirty} onOpenChange={(open: boolean) => !open && onClose()}>
            <DialogContent>
                <form className="locations-form" noValidate onSubmit={submit}>
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        <DialogDescription>{stock.title}. {t('Now: :stock.', { stock: stock.quantity })}</DialogDescription>
                    </DialogHeader>
                    {children}
                    {error !== '' && <p role="alert" className="locations-error">{error}</p>}
                    <DialogFooter>
                        <DialogClose asChild><Button type="button" variant="outline">{t('Cancel')}</Button></DialogClose>
                        <Button type="submit" disabled={form.processing}>{title}</Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

type FieldProps = { value: string; error?: string; onChange: (value: string) => void };
type Typing = { target: { value: string } };

function Choose({ id, label, choices, value, error, onChange }: FieldProps & { id: string; label: string; choices: Choices }) {
    return (
        <Field id={id} label={label} error={error} required>
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger id={id} aria-required aria-invalid={!!error} aria-describedby={error && `${id}-error`}><SelectValue placeholder="—" /></SelectTrigger>
                <SelectContent>{Object.entries(choices).map(([key, name]) => <SelectItem key={key} value={key}>{name}</SelectItem>)}</SelectContent>
            </Select>
        </Field>
    );
}

function Quantity({ value, error, onChange }: FieldProps) {
    return (
        <Field id="stock-quantity" label={t('Quantity')} error={error} required>
            <Input id="stock-quantity" type="number" step={1} value={value} aria-required aria-invalid={!!error} aria-describedby={error && 'stock-quantity-error'}
                onChange={(event: Typing) => onChange(event.target.value)} />
        </Field>
    );
}

function Note({ label, value, error, onChange }: FieldProps & { label: string }) {
    return (
        <Field id="stock-note" label={label} error={error}>
            <Textarea id="stock-note" maxLength={500} value={value} aria-invalid={!!error} aria-describedby={error && 'stock-note-error'} onChange={(event: Typing) => onChange(event.target.value)} />
        </Field>
    );
}

function Field({ id, label, error, required = false, children }: { id: string; label: string; error?: string; required?: boolean; children: ReactNode }) {
    return (
        <div className="locations-field">
            <Label htmlFor={id}>{label}{required && <span aria-hidden="true" className="locations-required">*</span>}</Label>
            {children}
            {error && <p id={`${id}-error`} role="alert" className="locations-error">{error}</p>}
        </div>
    );
}

function Fact({ label, children }: { label: string; children: ReactNode }) {
    return <div><dt>{label}</dt><dd>{children || '—'}</dd></div>;
}
