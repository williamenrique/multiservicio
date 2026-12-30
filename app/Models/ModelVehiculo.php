<?php
class ModelVehiculo {
    private $db;

    public function __construct(Database $db = null) {
        $this->db = $db ?: \App\Core\Database::getInstance();
    }

    public function buscarPorPlaca($placa) {
        $this->db->query("SELECT v.*, c.nombre as cliente_nombre, c.telefono as cliente_telefono 
                          FROM table_vehiculos v 
                          LEFT JOIN table_clientes c ON v.cliente_id = c.id 
                          WHERE v.placa = :placa");
        $this->db->bind(':placa', $placa);
        return $this->db->single();
    }

    public function registrar($data) {
        $this->db->query("INSERT INTO table_vehiculos (placa, marca, modelo, anio, color, cliente_id) 
                          VALUES (:placa, :marca, :modelo, :anio, :color, :cliente_id)");
        $this->db->bind(':placa', strtoupper($data['placa']));
        $this->db->bind(':marca', mb_strtoupper($data['marca'], 'UTF-8'));
        $this->db->bind(':modelo', mb_strtoupper($data['modelo'], 'UTF-8'));
        $this->db->bind(':anio', $data['anio']);
        $this->db->bind(':color', mb_strtoupper($data['color'], 'UTF-8'));
        $this->db->bind(':cliente_id', $data['cliente_id']);
        return $this->db->execute();
    }

    /**
     * Actualiza un vehículo existente
     */
    public function actualizar($data) {
        $this->db->query("UPDATE table_vehiculos 
                          SET marca = :marca, modelo = :modelo, anio = :anio, color = :color, cliente_id = :cliente_id
                          WHERE placa = :placa");
        $this->db->bind(':placa', strtoupper($data['placa']));
        $this->db->bind(':marca', mb_strtoupper($data['marca'], 'UTF-8'));
        $this->db->bind(':modelo', mb_strtoupper($data['modelo'], 'UTF-8'));
        $this->db->bind(':anio', $data['anio']);
        $this->db->bind(':color', mb_strtoupper($data['color'], 'UTF-8'));
        $this->db->bind(':cliente_id', $data['cliente_id']);
        return $this->db->execute();
    }

    public function obtenerHistorial($placa) {
        $this->db->query("SELECT os.*, s.nombre as mecanico_nombre 
                          FROM table_ordenes_servicio os
                          LEFT JOIN table_staff s ON os.mecanico_id = s.id
                          WHERE os.placa = :placa 
                          ORDER BY os.fecha_ingreso DESC");
        $this->db->bind(':placa', $placa);
        return $this->db->resultSet();
    }

    /**
     * Busca vehículos por placa, marca o modelo para el buscador global.
     */
    public function searchVehicles($term) {
        $like = '%' . $term . '%';
        $this->db->query("SELECT placa, marca, modelo FROM table_vehiculos
                          WHERE placa LIKE :term_placa 
                             OR marca LIKE :term_marca 
                             OR modelo LIKE :term_modelo 
                          LIMIT 5");
        $this->db->bind(':term_placa', $like);
        $this->db->bind(':term_marca', $like);
        $this->db->bind(':term_modelo', $like);
        return $this->db->resultSet();
    }
}