# Livewire

## Public properties

- A public property is writable from the browser: any visitor can send any value for it in a `/livewire/update` request, whatever the view shows.
- Add `#[Locked]` to every public property the browser has no reason to write: no `wire:model` on it and no `#[Url]`. Ids, model instances, class names, column names, sort keys, page sizes and tokens are locked.
- A locked property changes only through a component method that validates its argument against an allowlist (`match`, `in_array` on known values, an enum).
- Never use a public property as a method name, a column name or a class name (`$query->{$this->sortBy}()`) without that allowlist, locked or not.
- The author of a record is set on the server from `auth()->id()`, never read from a form property.
- A property that must stay writable (`wire:model`, `#[Url]`) is validated before each use: type, bounds, allowed values.
