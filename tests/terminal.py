"""Linux PTY smoke test. Run from the package root after composer install."""
import errno
import fcntl
import os
import pty
import select
import signal
import socket
import struct
import subprocess
import tempfile
import termios
import time


def read_until(fd, marker):
    output = bytearray()
    deadline = time.monotonic() + 15
    while marker not in output:
        remaining = deadline - time.monotonic()
        if remaining <= 0 or not select.select([fd], [], [], remaining)[0]:
            raise AssertionError(f"Missing {marker!r} in {output[-2000:]!r}")
        try:
            chunk = os.read(fd, 16384)
        except OSError as error:
            if error.errno != errno.EIO:
                raise
            chunk = b""
        if not chunk:
            raise AssertionError(f"Terminal closed before {marker!r}. Last output: {output[-2000:]!r}")
        output.extend(chunk)


def run_session(env, send_dumps):
    pid, fd = pty.fork()
    if pid == 0:
        fcntl.ioctl(0, termios.TIOCSWINSZ, struct.pack("HHHH", 32, 120, 0, 0))
        os.execvpe("php", ["php", "tests/Fixture/console.php", "server:tui-dump"], env)
    try:
        read_until(fd, b"Waiting for dumps...")
        if send_dumps:
            for label in ("first-dump", "second-dump"):
                subprocess.run(["php", "tests/Fixture/send.php", label], env=env, check=True, timeout=8)
                read_until(fd, label.encode())
        os.write(fd, b"q")
        read_until(fd, b"\x1b[?1049l")
        deadline = time.monotonic() + 5
        while time.monotonic() < deadline:
            exited, status = os.waitpid(pid, os.WNOHANG)
            if exited:
                pid = None
                assert os.waitstatus_to_exitcode(status) == 0
                return
            time.sleep(0.05)
        raise AssertionError("The terminal did not exit after q")
    finally:
        if pid:
            os.kill(pid, signal.SIGKILL)
            os.waitpid(pid, 0)
        os.close(fd)


if __name__ == "__main__":
    with socket.socket() as probe:
        probe.bind(("127.0.0.1", 0))
        port = probe.getsockname()[1]
    # DebugBundle can compile the dump destination into the cached container.
    with tempfile.TemporaryDirectory() as cache_dir:
        env = dict(
            os.environ,
            TERM="xterm-256color",
            VAR_DUMPER_SERVER=f"127.0.0.1:{port}",
            VAR_TUI_TEST_CACHE_DIR=cache_dir,
        )
        run_session(env, send_dumps=False)
        run_session(env, send_dumps=True)
