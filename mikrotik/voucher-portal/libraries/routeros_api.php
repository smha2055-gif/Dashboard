<?php
class RouterosAPI
{
    public $debug = false;

    private $socket;
    private $connected = false;

    public function connect($host, $user, $pass, $port = 8728)
    {
        $this->socket = @fsockopen($host, $port, $errno, $errstr, 5);

        if (!$this->socket) {
            return false;
        }

        $this->connected = true;

        $this->write("/login");
        $this->write("=name=$user");
        $this->write("=password=$pass");
        $this->write("");

        $response = $this->read();

        foreach ($response as $line) {
            if (strpos($line, "!trap") !== false) {
                $this->disconnect();
                return false;
            }
        }

        return true;
    }

    public function comm($command, $params = [])
    {
        if (!$this->connected) {
            return false;
        }

        $this->write($command);
        foreach ($params as $k => $v) {
            $word = is_string($k) && str_starts_with($k, '?')
                ? '?' . substr($k, 1) . '=' . (string)$v
                : '=' . $k . '=' . (string)$v;

            $this->write($word);
        }
        $this->write("");

        return $this->read();
    }

    private function write($word)
    {
        $len = strlen($word);
        fwrite($this->socket, $this->encodeLength($len));
        fwrite($this->socket, $word);
    }

    private function encodeLength($len)
    {
        if ($len < 0x80) {
            return chr($len);
        } elseif ($len < 0x4000) {
            $len |= 0x8000;
            return chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
        } elseif ($len < 0x200000) {
            $len |= 0xC00000;
            return chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
        } elseif ($len < 0x10000000) {
            $len |= 0xE0000000;
            return chr(($len >> 24) & 0xFF) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
        }

        return chr(0xF0) . chr(($len >> 24) & 0xFF) . chr(($len >> 16) & 0xFF) . chr(($len >> 8) & 0xFF) . chr($len & 0xFF);
    }

    private function read()
    {
        $response = [];

        while (true) {
            $byte = fread($this->socket, 1);
            if ($byte === false || strlen($byte) === 0) {
                break;
            }

            $len = ord($byte);
            if ($len & 0x80) {
                if (($len & 0xC0) === 0x80) {
                    $len = (($len & 0x3F) << 8) + ord(fread($this->socket, 1));
                } elseif (($len & 0xE0) === 0xC0) {
                    $len = (($len & 0x1F) << 16) + (ord(fread($this->socket, 1)) << 8) + ord(fread($this->socket, 1));
                } elseif (($len & 0xF0) === 0xE0) {
                    $len = (($len & 0x0F) << 24) + (ord(fread($this->socket, 1)) << 16) + (ord(fread($this->socket, 1)) << 8) + ord(fread($this->socket, 1));
                }
            }

            $word = ($len > 0) ? fread($this->socket, $len) : "";
            $response[] = $word;

            if ($word === "!done") {
                break;
            }
        }

        return $response;
    }

    public function disconnect()
    {
        if ($this->socket) {
            @fclose($this->socket);
        }
        $this->connected = false;
    }
}
