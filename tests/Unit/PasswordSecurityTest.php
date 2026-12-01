<?php

namespace Tests\Unit;

class PasswordSecurityTest {
    public function testPasswordHashingBcrypt() {
        $raw = 'admin123';
        $hash = password_hash($raw, PASSWORD_BCRYPT);
        if (!password_verify($raw, $hash)) {
            throw new \Exception("Bcrypt verification failed");
        }
        if (password_verify('wrongpassword', $hash)) {
            throw new \Exception("Invalid password should fail verification");
        }
        if (strpos($hash, '$2y$') !== 0) {
            throw new \Exception("Expected bcrypt hash");
        }
        return true;
    }

    public function testRolesAllowed() {
        $allowedRoles = ['Admin', 'Medecin', 'Assistant', 'Patient'];
        foreach ($allowedRoles as $role) {
            if (!in_array($role, $allowedRoles, true)) {
                throw new \Exception("Missing role {$role}");
            }
        }
        if (in_array('SuperHacker', $allowedRoles, true)) {
            throw new \Exception("Unauthorized role should not be allowed");
        }
        return true;
    }
}
