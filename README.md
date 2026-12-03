# Var TUI Dumper

Inspect Symfony `dump()` output in an interactive terminal. Expand nested values, navigate between dumps, and copy scalar values.

![Symfony request details and an order DTO in Var TUI Dumper](docs/images/screenshot-tui.png)

## Installation

Requires PHP 8.4.1 or later and Symfony 8.1 or later in the 8.x series. The bundle supports `symfony/tui` 8.1.9 through 8.1.x, and 8.2.x.

### Applications that use Symfony Flex

Run this command from your application directory. Symfony Flex registers the bundle automatically.

```console
composer require --dev pd-it-de/var-tui-dumper
```

### Applications that don't use Symfony Flex

Run the same Composer command and add the bundle to `config/bundles.php` for the `dev` environment. DebugBundle must also be enabled in `dev`.

```php
PdIt\VarTuiDumperBundle\VarTuiDumperBundle::class => ['dev' => true],
```

### Configure the dump destination

If DebugBundle already sends dumps to a TCP server, use its existing configuration. Otherwise, add this setting for the `dev` environment.

```yaml
# config/packages/dev/debug.yaml
debug:
    dump_destination: 'tcp://%env(VAR_DUMPER_SERVER)%'
```

## Usage

Start the viewer and trigger a request or console command that calls `dump()`.

```console
php bin/console server:tui-dump
```

Use the arrow keys to navigate, `c` to copy a scalar, `?` for keyboard shortcuts, and `q` to quit.

The viewer keeps up to 25 dumps by default. Change the limit with `--limit` or `l` in the viewer. Use `--fifo=on` or press `f` to let new dumps replace the oldest entry when the buffer is full.

```console
php bin/console server:tui-dump --limit=20 --fifo=on
```
