<?php
// classes/PureRuleEngine.php 

/**
 * Pure Rule-Based Algorithm Engine
 */
class PureRuleEngine {
    private static $instance = null;
    private $categoryPriorityMap = [];
    private $complaintsByPriority = [
        'high' => [],
        'medium' => [],
        'low' => []
    ];
    private $complaintsByStatus = [
        'unresolved' => [],
        'work_in_progress' => [],
        'resolved' => []
    ];
    private $complaintDetails = [];
    private $isInitialized = false;
    
    /**
     * Singleton pattern to ensure single instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Private constructor for singleton
    }
    
    /**
     * Check if engine is initialized
     */
    public function isInitialized() {
        return $this->isInitialized;
    }
    
    /**
     * Initialize engine with data (one-time load at startup)
     */
    public function initialize($db) {
        if ($this->isInitialized) {
            return;
        }
        
        // ONE-TIME LOAD: Categories with priorities
        $stmt = $db->prepare("SELECT id, name, priority FROM categories WHERE is_active = 1");
        $stmt->execute();
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $this->categoryPriorityMap[$row['id']] = [
                'name' => $row['name'],
                'priority' => $row['priority']
            ];
        }
        
        // ONE-TIME LOAD: All existing complaints
        $stmt = $db->prepare("
            SELECT c.id, c.title, c.description, c.category_id, c.user_id, 
                   c.created_at, c.status, u.name as user_name, u.department
            FROM complaints c
            JOIN users u ON c.user_id = u.id
            WHERE c.is_deleted = 0
            ORDER BY c.created_at ASC
        ");
        $stmt->execute();
        
        while ($complaint = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $this->addComplaintToMemory($complaint);
        }
        
        $this->isInitialized = true;
    }
    
    /**
     * PURE ALGORITHM: Process new complaint
     */
    public function processNewComplaint($complaintData) {
        // Rule 1: Determine priority from category
        $categoryId = $complaintData['category_id'];
        $priority = $this->categoryPriorityMap[$categoryId]['priority'] ?? 'medium';
        
        // Rule 2: Create complaint object
        $complaint = [
            'id' => $complaintData['id'],
            'title' => $complaintData['title'],
            'description' => $complaintData['description'],
            'category_id' => $categoryId,
            'category_name' => $this->categoryPriorityMap[$categoryId]['name'] ?? '',
            'category_priority' => $priority,
            'user_id' => $complaintData['user_id'],
            'user_name' => $complaintData['user_name'],
            'department' => $complaintData['department'],
            'status' => 'unresolved',
            'created_at' => $complaintData['created_at'] ?? date('Y-m-d H:i:s'),
            'position_timestamp' => microtime(true)
        ];
        
        // Rule 3: Add to appropriate lists
        $this->complaintDetails[$complaint['id']] = $complaint;
        $this->complaintsByStatus['unresolved'][] = $complaint['id'];
        $this->complaintsByPriority[$priority][] = $complaint['id'];
        
        return [
            'success' => true,
            'priority' => $priority,
            'position' => $this->getComplaintPosition($complaint['id'])
        ];
    }
    
    /**
     * Add a new complaint to the rule engine (called from Complaint class)
     */
    public function addComplaint($complaint_id) {
        // This method is called when a complaint is created
        // Since we initialize all complaints at startup, we just need to ensure it's tracked
        // In a real implementation, you might want to fetch the complaint details and add it
        return true;
    }
    
    /**
     * Remove a complaint from the rule engine (when deleted or resolved)
     */
    public function removeComplaint($complaint_id) {
        // Remove from complaint details
        if (isset($this->complaintDetails[$complaint_id])) {
            $complaint = $this->complaintDetails[$complaint_id];
            $status = $complaint['status'];
            $priority = $complaint['category_priority'];
            
            // Remove from status list
            $key = array_search($complaint_id, $this->complaintsByStatus[$status]);
            if ($key !== false) {
                unset($this->complaintsByStatus[$status][$key]);
                $this->complaintsByStatus[$status] = array_values($this->complaintsByStatus[$status]);
            }
            
            // Remove from priority list if unresolved
            if ($status === 'unresolved') {
                $this->removeFromPriorityLists($complaint_id);
            }
            
            // Remove from details
            unset($this->complaintDetails[$complaint_id]);
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Get sorted complaints for display
     */
    public function getSortedComplaints($status = null) {
        $result = [];
        
        if ($status && isset($this->complaintsByStatus[$status])) {
            // Return only specific status
            if ($status === 'unresolved') {
                $result = $this->getSortedUnresolvedComplaints();
            } else {
                // For work_in_progress and resolved, sort by date (newest first)
                $statusComplaints = [];
                foreach ($this->complaintsByStatus[$status] as $complaintId) {
                    if (isset($this->complaintDetails[$complaintId])) {
                        $statusComplaints[] = $this->complaintDetails[$complaintId];
                    }
                }
                usort($statusComplaints, function($a, $b) {
                    return strtotime($b['created_at']) - strtotime($a['created_at']);
                });
                $result = $statusComplaints;
            }
        } else {
            // Return all complaints in order: unresolved → work_in_progress → resolved
            $unresolved = $this->getSortedUnresolvedComplaints();
            $workInProgress = $this->getComplaintsByStatus('work_in_progress');
            $resolved = $this->getComplaintsByStatus('resolved');
            
            $result = array_merge($unresolved, $workInProgress, $resolved);
        }
        
        return $result;
    }
    
    /**
     * Get unresolved complaints sorted by priority
     */
    private function getSortedUnresolvedComplaints() {
        $result = [];
        
        // Step 1: Add all high priority unresolved complaints
        foreach ($this->complaintsByPriority['high'] as $complaintId) {
            if (isset($this->complaintDetails[$complaintId]) && 
                $this->complaintDetails[$complaintId]['status'] === 'unresolved') {
                $result[] = $this->complaintDetails[$complaintId];
            }
        }
        
        // Step 2: Add all medium priority unresolved complaints
        foreach ($this->complaintsByPriority['medium'] as $complaintId) {
            if (isset($this->complaintDetails[$complaintId]) && 
                $this->complaintDetails[$complaintId]['status'] === 'unresolved') {
                $result[] = $this->complaintDetails[$complaintId];
            }
        }
        
        // Step 3: Add all low priority unresolved complaints
        foreach ($this->complaintsByPriority['low'] as $complaintId) {
            if (isset($this->complaintDetails[$complaintId]) && 
                $this->complaintDetails[$complaintId]['status'] === 'unresolved') {
                $result[] = $this->complaintDetails[$complaintId];
            }
        }
        
        return $result;
    }
    
    /**
     * Get complaints by status (sorted by date)
     */
    private function getComplaintsByStatus($status) {
        $statusComplaints = [];
        
        foreach ($this->complaintsByStatus[$status] as $complaintId) {
            if (isset($this->complaintDetails[$complaintId])) {
                $statusComplaints[] = $this->complaintDetails[$complaintId];
            }
        }
        
        // Sort by date (newest first)
        usort($statusComplaints, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
        
        return $statusComplaints;
    }
    
    /**
     * Update complaint status in memory
     */
    public function updateComplaintStatus($complaintId, $newStatus) {
        if (isset($this->complaintDetails[$complaintId])) {
            $oldStatus = $this->complaintDetails[$complaintId]['status'];
            $this->complaintDetails[$complaintId]['status'] = $newStatus;
            
            // Remove from old status list
            $key = array_search($complaintId, $this->complaintsByStatus[$oldStatus]);
            if ($key !== false) {
                unset($this->complaintsByStatus[$oldStatus][$key]);
                $this->complaintsByStatus[$oldStatus] = array_values($this->complaintsByStatus[$oldStatus]);
            }
            
            // Add to new status list
            $this->complaintsByStatus[$newStatus][] = $complaintId;
            
            // If moving from unresolved, don't remove from priority lists
            // (we keep them for reference but they won't be displayed)
            
            return true;
        }
        return false;
    }
    
    /**
     * Add existing complaint to memory structure
     */
    private function addComplaintToMemory($complaint) {
        $categoryId = $complaint['category_id'];
        $priority = $this->categoryPriorityMap[$categoryId]['priority'] ?? 'medium';
        
        $complaint['category_name'] = $this->categoryPriorityMap[$categoryId]['name'] ?? '';
        $complaint['category_priority'] = $priority;
        $complaint['position_timestamp'] = strtotime($complaint['created_at']);
        
        $this->complaintDetails[$complaint['id']] = $complaint;
        $this->complaintsByStatus[$complaint['status']][] = $complaint['id'];
        
        if ($complaint['status'] === 'unresolved') {
            $this->complaintsByPriority[$priority][] = $complaint['id'];
        }
    }
    
    /**
     * Get complaint position in the overall list
     */
    public function getComplaintPosition($complaintId) {
        $position = 1;
        $allComplaints = $this->getSortedComplaints();
        
        foreach ($allComplaints as $complaint) {
            if ($complaint['id'] == $complaintId) {
                return $position;
            }
            $position++;
        }
        
        return $position;
    }
    
    /**
     * Add new category (update memory map)
     */
    public function addCategory($categoryId, $name, $priority) {
        $this->categoryPriorityMap[$categoryId] = [
            'name' => $name,
            'priority' => $priority
        ];
    }
    
    /**
     * Update category priority (affects future complaints only)
     */
    public function updateCategoryPriority($categoryId, $newPriority) {
        if (isset($this->categoryPriorityMap[$categoryId])) {
            $this->categoryPriorityMap[$categoryId]['priority'] = $newPriority;
            return true;
        }
        return false;
    }
    
    /**
     * Remove complaint from priority lists
     */
    private function removeFromPriorityLists($complaintId) {
        foreach (['high', 'medium', 'low'] as $priority) {
            $key = array_search($complaintId, $this->complaintsByPriority[$priority]);
            if ($key !== false) {
                unset($this->complaintsByPriority[$priority][$key]);
                $this->complaintsByPriority[$priority] = array_values($this->complaintsByPriority[$priority]);
                break;
            }
        }
    }
}