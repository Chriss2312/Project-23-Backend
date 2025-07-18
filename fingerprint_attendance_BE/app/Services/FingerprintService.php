<?php

namespace App\Services;

use App\Models\Fingerprint;
use App\Models\Employee;
use Illuminate\Support\Facades\Log;

class FingerprintService
{
    /**
     * Store a new fingerprint template for an employee
     *
     * @param int $employeeId The employee ID
     * @param string $templateData The binary fingerprint template data
     * @param int $fingerPosition The finger position (0-9)
     * @param array $metadata Additional metadata
     * @return Fingerprint
     */
    public function storeFingerprint(int $employeeId, string $templateData, int $fingerPosition, array $metadata = []): Fingerprint
    {
        // Check if employee exists
        $employee = Employee::findOrFail($employeeId);
        
        // Check if this finger position already exists for this employee and delete if it does
        $existingFingerprint = Fingerprint::where('employee_id', $employeeId)
            ->where('finger_position', $fingerPosition)
            ->first();
            
        if ($existingFingerprint) {
            $existingFingerprint->delete();
        }
        
        // Create new fingerprint record
        return Fingerprint::create([
            'employee_id' => $employeeId,
            'template_data' => $templateData,
            'finger_position' => $fingerPosition,
            'metadata' => $metadata
        ]);
    }
    
    /**
     * Match a fingerprint against stored templates
     *
     * @param string $templateData The fingerprint template to match
     * @param int|null $employeeId Optional employee ID to limit search
     * @return array Contains match result, employee_id if matched, and confidence score
     */
    public function matchFingerprint(string $templateData, ?int $employeeId = null): array
    {
        $query = Fingerprint::query();
        
        // If employee ID is provided, only check against that employee's fingerprints
        if ($employeeId) {
            $query->where('employee_id', $employeeId);
        }
        
        $fingerprints = $query->get();
        
        $bestMatch = null;
        $bestScore = 0;
        
        foreach ($fingerprints as $fingerprint) {
            // Calculate similarity score between the provided template and stored template
            // This is a placeholder - actual implementation depends on the fingerprint algorithm used
            $score = $this->calculateSimilarity($templateData, $fingerprint->template_data);
            
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $fingerprint;
            }
        }
        
        // Determine if it's a match (typically use a threshold, e.g., 80%)
        $threshold = config('fingerprint.match_threshold', 80);
        $isMatch = $bestScore >= $threshold;
        
        return [
            'is_match' => $isMatch,
            'fingerprint_id' => $isMatch ? $bestMatch->id : null,
            'employee_id' => $isMatch ? $bestMatch->employee_id : null,
            'confidence' => $bestScore,
            'finger_position' => $isMatch ? $bestMatch->finger_position : null
        ];
    }
    
    /**
     * Calculate similarity between two fingerprint templates
     * This is a placeholder method - actual implementation depends on the fingerprint SDK/library used
     *
     * @param string $template1 First fingerprint template
     * @param string $template2 Second fingerprint template
     * @return float Similarity score (0-100)
     */
    protected function calculateSimilarity(string $template1, string $template2): float
    {
        // This is where you would integrate with your fingerprint matching library
        // For example, if using a commercial SDK:
        // return YourFingerprintSDK::compareFingerprintTemplates($template1, $template2);
        
        // Placeholder implementation - this would be replaced with actual matching logic
        // from your fingerprint SDK or algorithm
        // 
        // Example integration with a hypothetical SDK:
        /*
        try {
            $matcher = new \FingerprintSDK\Matcher();
            return $matcher->compare($template1, $template2);
        } catch (\Exception $e) {
            Log::error('Fingerprint matching error: ' . $e->getMessage());
            return 0;
        }
        */
        
        // Return random value for demonstration
        // IMPORTANT: Replace this with actual fingerprint matching logic
        return rand(30, 100);
    }
    
    /**
     * Delete a fingerprint template
     *
     * @param int $fingerprintId
     * @return bool
     */
    public function deleteFingerprint(int $fingerprintId): bool
    {
        $fingerprint = Fingerprint::findOrFail($fingerprintId);
        return $fingerprint->delete();
    }
    
    /**
     * Get all fingerprints for an employee
     *
     * @param int $employeeId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getEmployeeFingerprints(int $employeeId)
    {
        return Fingerprint::where('employee_id', $employeeId)->get();
    }
}