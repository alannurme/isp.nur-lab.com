<?php
// includes/RouterosAPI.php (Final Standard Version)

if (!class_exists('RouterosAPI')) {
class RouterosAPI {
    public $debug = false;
    public $connected = false;
    public $port = 8728;
    public $timeout = 6;
    public $socket;
    public $error_no;
    public $error_str;

    public function connect($ip, $login, $password) {
        $effective_timeout = min((int)($this->timeout ?: 2), 2);
        @ini_set('default_socket_timeout', $effective_timeout);
        
        $context = stream_context_create();
        $target = "tcp://{$ip}:{$this->port}";
        $this->socket = @stream_socket_client($target, $this->error_no, $this->error_str, $effective_timeout, STREAM_CLIENT_CONNECT, $context);
        
        if (!$this->socket) {
            $this->error_str = "Connection Failed: Router IP ($ip:$this->port) is unreachable or offline.";
            return false;
        }
        @stream_set_timeout($this->socket, $effective_timeout);

        // Attempt modern direct login first (RouterOS 6.43+ and RouterOS 7.x)
        if ($this->login_legacy($login, $password)) return true;
        
        // If modern login failed, reconnect fresh socket and try challenge login
        $this->disconnect();
        $this->socket = @stream_socket_client($target, $this->error_no, $this->error_str, $effective_timeout, STREAM_CLIENT_CONNECT, $context);
        if ($this->socket) {
            @stream_set_timeout($this->socket, $effective_timeout);
            if ($this->login_standard($login, $password)) return true;
        }

        $this->error_str = "Login Failed: Invalid username/password or API disabled on router.";
        return false;
    }

    private function login_standard($login, $password) {
        $this->write('/login');
        $res = $this->read(false);
        if (isset($res[0]) && $res[0] == '!done' && isset($res[1]) && preg_match('/=ret=([0-9a-f]+)/', $res[1], $m)) {
            $this->write('/login', false);
            $this->write('=name=' . $login, false);
            $this->write('=response=00' . md5(chr(0) . $password . pack('H*', $m[1])));
            $res = $this->read(false);
            if (isset($res[0]) && $res[0] == '!done') {
                $this->connected = true;
                return true;
            }
        }
        return false;
    }

    private function login_legacy($login, $password) {
        $this->write('/login', false);
        $this->write('=name=' . $login, false);
        $this->write('=password=' . $password);
        $res = $this->read(false);
        if (isset($res[0]) && $res[0] == '!done') {
            $this->connected = true;
            return true;
        }
        return false;
    }

    public function disconnect() {
        if (is_resource($this->socket)) fclose($this->socket);
        $this->connected = false;
    }

    public function write($word, $end = true) {
        $this->encode_length(strlen($word));
        fwrite($this->socket, $word);
        if ($end) fwrite($this->socket, chr(0));
    }

    public function read($parse = true) {
        $all_responses = array();
        while (true) {
            if (!$this->socket || feof($this->socket)) break;
            $res = array();
            while (true) {
                if (!$this->socket || feof($this->socket)) break 2;
                $char = fread($this->socket, 1);
                if ($char === false || ($char === '' && feof($this->socket))) {
                    break 2;
                }
                if ($char === '') {
                    usleep(10000);
                    $meta = @stream_get_meta_data($this->socket);
                    if ($meta['timed_out'] || feof($this->socket)) break 2;
                    continue;
                }
                $byte = ord($char);
                if ($byte == 0) break;
                if ($byte < 128) $len = $byte;
                elseif ($byte < 192) $len = (($byte - 128) << 8) + ord(fread($this->socket, 1));
                elseif ($byte < 224) $len = (($byte - 192) << 16) + (ord(fread($this->socket, 1)) << 8) + ord(fread($this->socket, 1));
                elseif ($byte < 240) $len = (($byte - 224) << 24) + (ord(fread($this->socket, 1)) << 16) + (ord(fread($this->socket, 1)) << 8) + ord(fread($this->socket, 1));
                else $len = 0;

                $packet = '';
                while ($len > 0) {
                    $t = fread($this->socket, $len);
                    if ($t === false || feof($this->socket)) break;
                    $packet .= $t;
                    $len -= strlen($t);
                }
                $res[] = $packet;
            }
            $all_responses = array_merge($all_responses, $res);
            if (isset($res[0]) && ($res[0] == '!done' || $res[0] == '!trap')) {
                break;
            }
        }
        return $parse ? $this->parse($all_responses) : $all_responses;
    }

    private function encode_length($len) {
        if ($len < 128) fwrite($this->socket, chr($len));
        elseif ($len < 16384) {
            $len += 0x8000;
            fwrite($this->socket, chr(($len >> 8) & 0xFF));
            fwrite($this->socket, chr($len & 0xFF));
        } elseif ($len < 2097152) {
            $len += 0xC00000;
            fwrite($this->socket, chr(($len >> 16) & 0xFF));
            fwrite($this->socket, chr(($len >> 8) & 0xFF));
            fwrite($this->socket, chr($len & 0xFF));
        }
    }

    private function parse($response) {
        $result = array(); $i = 0;
        foreach ($response as $re) {
            if ($re == '!re' || $re == '!done' || $re == '!trap') {
                $i++;
                $result[$i - 1]['type'] = $re;
            } elseif (substr($re, 0, 1) == '=') {
                $re = substr($re, 1);
                $pos = strpos($re, '=');
                if ($pos !== false) {
                    $key = substr($re, 0, $pos);
                    $val = substr($re, $pos + 1);
                    $result[$i - 1][$key] = $val;
                }
            }
        }
        return $result;
    }

    public function comm($com, $arr = array()) {
        $this->write($com, count($arr) == 0);
        $count = 1;
        foreach ($arr as $k => $v) {
            if (strpos($k, '?') === 0) {
                $this->write($k . '=' . $v, $count == count($arr));
            } else {
                $this->write('=' . $k . '=' . $v, $count == count($arr));
            }
            $count++;
        }
        return $this->read();
    }
}
}
