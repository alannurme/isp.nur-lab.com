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
        $host = function_exists('formatSocketHost') ? formatSocketHost($ip) : ((strpos(trim($ip, '[]'), ':') !== false && filter_var(trim($ip, '[]'), FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) ? '[' . trim($ip, '[]') . ']' : $ip);
        $this->socket = @fsockopen($host, $this->port, $this->error_no, $this->error_str, $this->timeout);
        if (!$this->socket) {
            $this->error_str = "Socket Error: " . $this->error_str;
            return false;
        }

        socket_set_timeout($this->socket, $this->timeout);

        // Attempt login
        if ($this->login_standard($login, $password)) return true;
        
        // If failed, try legacy
        $this->disconnect();
        $this->socket = @fsockopen($host, $this->port, $this->error_no, $this->error_str, $this->timeout);
        if ($this->login_legacy($login, $password)) return true;

        $this->error_str = "Login Failed: Invalid credentials or API disabled.";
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
            $res = array();
            while (true) {
                $byte = ord(fread($this->socket, 1));
                if ($byte == 0) break;
                if ($byte < 128) $len = $byte;
                elseif ($byte < 192) $len = (($byte - 128) << 8) + ord(fread($this->socket, 1));
                elseif ($byte < 224) $len = (($byte - 192) << 16) + (ord(fread($this->socket, 1)) << 8) + ord(fread($this->socket, 1));
                elseif ($byte < 240) $len = (($byte - 224) << 24) + (ord(fread($this->socket, 1)) << 16) + (ord(fread($this->socket, 1)) << 8) + ord(fread($this->socket, 1));
                else $len = 0;

                $packet = '';
                while ($len > 0) {
                    $t = fread($this->socket, $len);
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
