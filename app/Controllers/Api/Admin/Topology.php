<?php

namespace App\Controllers\Api\Admin;

use App\Controllers\BaseController;
use CodeIgniter\API\ResponseTrait;

class Topology extends BaseController
{
    use ResponseTrait;

    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->ensureSchema();
    }

    private function ensureSchema()
    {
        try {
            $this->db->query("CREATE TABLE IF NOT EXISTS topology_nodes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL,
                label TEXT NOT NULL,
                type TEXT NOT NULL,
                x INT DEFAULT 0,
                y INT DEFAULT 0,
                metadata TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (company_id) REFERENCES companies(id)
            )");

            $this->db->query("CREATE TABLE IF NOT EXISTS topology_connections (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL,
                from_node_id INT NOT NULL,
                to_node_id INT NOT NULL,
                connection_type TEXT DEFAULT 'fiber',
                color TEXT DEFAULT '#97c2fc',
                metadata TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (company_id) REFERENCES companies(id),
                FOREIGN KEY (from_node_id) REFERENCES topology_nodes(id),
                FOREIGN KEY (to_node_id) REFERENCES topology_nodes(id)
            )");
        } catch (\Throwable $e) {}
    }

    public function handle()
    {
        $session = session();
        if (!$session->get('admin_logged_in') && !$session->get('company_id')) {
            return $this->respond(['error' => 'Unauthorized'], 401);
        }

        $companyId = $session->get('company_id') ?? 1;
        $request = $this->request;
        $method = $request->getMethod(true);
        $action = $request->getGet('action') ?? '';

        if ($method === 'GET') {
            $nodes = $this->db->table('topology_nodes')->where('company_id', $companyId)->get()->getResultArray();
            $connections = $this->db->table('topology_connections')->where('company_id', $companyId)->get()->getResultArray();

            return $this->respond([
                'success'     => true,
                'nodes'       => $nodes,
                'connections' => $connections
            ]);
        }

        if ($method === 'POST') {
            $rawInput = $request->getBody();
            $data = json_decode($rawInput, true) ?: $request->getPost();

            if ($action === 'add_node') {
                $label = $data['label'] ?? 'New Node';
                $type  = $data['type'] ?? 'router';
                $x     = (int)($data['x'] ?? 0);
                $y     = (int)($data['y'] ?? 0);
                $meta  = isset($data['metadata']) ? json_encode($data['metadata']) : null;

                $this->db->table('topology_nodes')->insert([
                    'company_id' => $companyId,
                    'label'      => $label,
                    'type'       => $type,
                    'x'          => $x,
                    'y'          => $y,
                    'metadata'   => $meta
                ]);

                return $this->respond(['success' => true, 'id' => $this->db->insertID()]);
            }

            if ($action === 'connect') {
                $fromNode = (int)($data['from_node_id'] ?? 0);
                $toNode   = (int)($data['to_node_id'] ?? 0);
                $type     = $data['connection_type'] ?? 'fiber';
                $color    = $data['color'] ?? '#97c2fc';
                $meta     = isset($data['metadata']) ? json_encode($data['metadata']) : null;

                if (!$fromNode || !$toNode) {
                    return $this->respond(['error' => 'Missing from/to node ID'], 400);
                }

                $this->db->table('topology_connections')->insert([
                    'company_id'      => $companyId,
                    'from_node_id'    => $fromNode,
                    'to_node_id'      => $toNode,
                    'connection_type' => $type,
                    'color'           => $color,
                    'metadata'        => $meta
                ]);

                return $this->respond(['success' => true, 'id' => $this->db->insertID()]);
            }

            if ($action === 'delete_node') {
                $id = (int)($data['id'] ?? 0);
                if ($id) {
                    $this->db->table('topology_connections')->groupStart()->where('from_node_id', $id)->orWhere('to_node_id', $id)->groupEnd()->delete();
                    $this->db->table('topology_nodes')->where('id', $id)->where('company_id', $companyId)->delete();
                }
                return $this->respond(['success' => true]);
            }

            if ($action === 'delete_connection') {
                $id = (int)($data['id'] ?? 0);
                if ($id) {
                    $this->db->table('topology_connections')->where('id', $id)->where('company_id', $companyId)->delete();
                }
                return $this->respond(['success' => true]);
            }
        }

        return $this->respond(['error' => 'Invalid action'], 400);
    }
}
