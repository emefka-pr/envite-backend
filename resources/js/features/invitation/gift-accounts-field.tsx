import { Plus, Trash2, Wallet } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Combobox } from '@/components/ui/combobox'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import type { GiftAccount } from '@/types'

const MAX_ACCOUNTS = 4

const ACCOUNT_TYPES = [
  { value: 'bank', label: 'Bank' },
  { value: 'ewallet', label: 'E-Wallet' },
]

const EMPTY_ACCOUNT: GiftAccount = {
  type: 'bank',
  label: '',
  bank_name: '',
  account_number: '',
  account_holder: '',
}

interface GiftAccountsFieldProps {
  value: GiftAccount[]
  onChange: (accounts: GiftAccount[]) => void
  errors: Record<string, string>
  disabled?: boolean
}

/**
 * Repeatable editor for gift accounts (bank / e-wallet).
 *
 * Empty rows are dropped server-side before validation, so the customer can
 * leave a row untouched without triggering required-field errors.
 */
export function GiftAccountsField({ value, onChange, errors, disabled = false }: GiftAccountsFieldProps) {
  const update = (index: number, patch: Partial<GiftAccount>) => {
    onChange(value.map((account, i) => (i === index ? { ...account, ...patch } : account)))
  }

  const remove = (index: number) => {
    onChange(value.filter((_, i) => i !== index))
  }

  const add = () => {
    if (value.length >= MAX_ACCOUNTS) return
    onChange([...value, { ...EMPTY_ACCOUNT }])
  }

  return (
    <div className="space-y-4">
      {value.length === 0 && (
        <div className="rounded-lg border border-dashed p-6 text-center">
          <Wallet className="mx-auto mb-2 h-6 w-6 text-muted-foreground" />
          <p className="text-sm font-medium">Belum ada rekening</p>
          <p className="text-xs text-muted-foreground">
            Tambahkan rekening bank atau e-wallet agar tamu bisa mengirim hadiah.
          </p>
        </div>
      )}

      {value.map((account, index) => {
        const fieldError = (field: keyof GiftAccount) => errors[`gift_accounts.${index}.${field}`]

        return (
          <div key={index} className="space-y-3 rounded-lg border p-4">
            <div className="flex items-center justify-between gap-3">
              <p className="text-sm font-medium">Rekening {index + 1}</p>
              <Button
                type="button"
                variant="ghost"
                size="sm"
                onClick={() => remove(index)}
                disabled={disabled}
                aria-label={`Hapus rekening ${index + 1}`}
              >
                <Trash2 className="h-4 w-4" />
                Hapus
              </Button>
            </div>

            <div className="grid gap-3 sm:grid-cols-2">
              <div className="space-y-2">
                <Label>Jenis</Label>
                <Combobox
                  value={account.type ?? 'bank'}
                  onChange={(type) => update(index, { type: type as GiftAccount['type'] })}
                  options={ACCOUNT_TYPES}
                  searchable={false}
                  disabled={disabled}
                />
                {fieldError('type') && (
                  <p className="text-xs text-destructive">{fieldError('type')}</p>
                )}
              </div>

              <div className="space-y-2">
                <Label>Label (opsional)</Label>
                <Input
                  placeholder="e.g. Mempelai Pria"
                  value={account.label ?? ''}
                  onChange={(e) => update(index, { label: e.target.value })}
                  error={fieldError('label')}
                  disabled={disabled}
                />
                {fieldError('label') && (
                  <p className="text-xs text-destructive">{fieldError('label')}</p>
                )}
              </div>

              <div className="space-y-2">
                <Label>Bank / Provider</Label>
                <Input
                  placeholder={account.type === 'ewallet' ? 'e.g. DANA' : 'e.g. BCA'}
                  value={account.bank_name}
                  onChange={(e) => update(index, { bank_name: e.target.value })}
                  error={fieldError('bank_name')}
                  disabled={disabled}
                />
                {fieldError('bank_name') && (
                  <p className="text-xs text-destructive">{fieldError('bank_name')}</p>
                )}
              </div>

              <div className="space-y-2">
                <Label>Nomor Rekening</Label>
                <Input
                  type="text"
                  inputMode="numeric"
                  placeholder="e.g. 1234567890"
                  value={account.account_number}
                  onChange={(e) => update(index, { account_number: e.target.value })}
                  error={fieldError('account_number')}
                  disabled={disabled}
                />
                {fieldError('account_number') && (
                  <p className="text-xs text-destructive">{fieldError('account_number')}</p>
                )}
              </div>

              <div className="space-y-2 sm:col-span-2">
                <Label>Atas Nama</Label>
                <Input
                  placeholder="e.g. Budi Santoso"
                  value={account.account_holder}
                  onChange={(e) => update(index, { account_holder: e.target.value })}
                  error={fieldError('account_holder')}
                  disabled={disabled}
                />
                {fieldError('account_holder') && (
                  <p className="text-xs text-destructive">{fieldError('account_holder')}</p>
                )}
              </div>
            </div>
          </div>
        )
      })}

      {errors.gift_accounts && <p className="text-xs text-destructive">{errors.gift_accounts}</p>}

      <Button
        type="button"
        variant="outline"
        size="sm"
        onClick={add}
        disabled={disabled || value.length >= MAX_ACCOUNTS}
      >
        <Plus className="h-4 w-4" />
        Tambah Rekening
      </Button>
      <p className="text-xs text-muted-foreground">Maksimal {MAX_ACCOUNTS} rekening.</p>
    </div>
  )
}
