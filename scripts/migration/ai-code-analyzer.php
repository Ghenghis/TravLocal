<?php
/**
 * AI-Powered Code Analysis and Migration Assistant
 * 
 * This script uses AI APIs to analyze legacy code patterns and suggest modern fixes
 * for the TravianZ1 enterprise migration.
 */

class AICodeAnalyzer
{
    private $openaiApiKey;
    private $projectRoot;
    private $logFile;
    private $analysisResults = [];

    public function __construct($projectRoot)
    {
        $this->projectRoot = rtrim($projectRoot, '/\\');
        $this->logFile = $this->projectRoot . '/logs/ai-analysis-' . date('Y-m-d-H-i-s') . '.log';
        
        // Load API key from environment
        $this->openaiApiKey = $_ENV['OPENAI_API_KEY'] ?? null;
        
        if (!$this->openaiApiKey) {
            throw new Exception("OpenAI API key not found. Set OPENAI_API_KEY environment variable.");
        }
        
        // Ensure logs directory exists
        if (!is_dir(dirname($this->logFile))) {
            mkdir(dirname($this->logFile), 0755, true);
        }
    }

    /**
     * Analyze a PHP file for legacy patterns and security issues
     */
    public function analyzeFile($filepath)
    {
        if (!file_exists($filepath)) {
            $this->log("File not found: $filepath");
            return null;
        }

        $content = file_get_contents($filepath);
        $filename = basename($filepath);
        
        $this->log("Analyzing file: $filename");

        // Prepare the AI prompt
        $prompt = $this->createAnalysisPrompt($content, $filename);
        
        // Get AI analysis
        $analysis = $this->callOpenAI($prompt);
        
        if ($analysis) {
            $this->analysisResults[$filename] = $analysis;
            $this->log("Analysis completed for: $filename");
            return $analysis;
        }
        
        return null;
    }

    /**
     * Create a comprehensive analysis prompt for AI
     */
    private function createAnalysisPrompt($code, $filename)
    {
        return "Analyze this PHP file from a legacy Travian game for security vulnerabilities and modernization opportunities. 

File: $filename

Code:
```php
" . substr($code, 0, 4000) . "
```

Please provide analysis in JSON format with the following structure:
{
  \"security_issues\": [
    {\"type\": \"vulnerability_type\", \"line\": 0, \"description\": \"issue description\", \"severity\": \"high|medium|low\", \"fix\": \"suggested fix\"}
  ],
  \"modernization_opportunities\": [
    {\"type\": \"improvement_type\", \"line\": 0, \"description\": \"improvement description\", \"modern_approach\": \"suggested modern code\"}
  ],
  \"php8_compatibility\": [
    {\"issue\": \"compatibility issue\", \"line\": 0, \"fix\": \"php 8.3 compatible code\"}
  ],
  \"code_quality\": {
    \"complexity_score\": 0-10,
    \"maintainability\": \"high|medium|low\",
    \"suggestions\": [\"suggestion1\", \"suggestion2\"]
  }
}

Focus on:
1. SQL injection vulnerabilities
2. XSS vulnerabilities  
3. preg_replace /e modifier usage
4. Deprecated PHP functions (each, get_magic_quotes, etc.)
5. PHP 8.3 compatibility issues
6. PSR-4 namespace opportunities
7. Security best practices
8. Performance improvements";
    }

    /**
     * Call OpenAI API for code analysis
     */
    private function callOpenAI($prompt)
    {
        $url = 'https://api.openai.com/v1/chat/completions';
        
        $data = [
            'model' => 'gpt-4',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are a senior PHP security expert and code modernization specialist. Analyze legacy PHP code for security vulnerabilities and provide specific, actionable fixes.'
                ],
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'max_tokens' => 2000,
            'temperature' => 0.1
        ];

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->openaiApiKey
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            $this->log("OpenAI API error: HTTP $httpCode - $response");
            return null;
        }

        $result = json_decode($response, true);
        
        if (isset($result['choices'][0]['message']['content'])) {
            $content = $result['choices'][0]['message']['content'];
            
            // Extract JSON from the response
            if (preg_match('/\{.*\}/s', $content, $matches)) {
                return json_decode($matches[0], true);
            }
        }

        return null;
    }

    /**
     * Analyze multiple files and generate comprehensive report
     */
    public function analyzeProject($filePattern = '*.php')
    {
        $this->log("Starting AI-powered project analysis...");
        
        $files = $this->getProjectFiles($filePattern);
        $totalFiles = count($files);
        $processed = 0;
        
        foreach ($files as $file) {
            $processed++;
            $this->log("Processing file $processed/$totalFiles: " . basename($file));
            
            $this->analyzeFile($file);
            
            // Rate limiting - wait 1 second between API calls
            sleep(1);
        }
        
        $this->generateReport();
        $this->log("Analysis completed. Report generated.");
    }

    /**
     * Get PHP files to analyze
     */
    private function getProjectFiles($pattern)
    {
        $files = [];
        $directories = [
            $this->projectRoot . '/GameEngine',
            $this->projectRoot . '/Admin',
            $this->projectRoot . '/Security'
        ];

        foreach ($directories as $dir) {
            if (is_dir($dir)) {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($dir)
                );

                foreach ($iterator as $file) {
                    if ($file->isFile() && $file->getExtension() === 'php') {
                        $files[] = $file->getPathname();
                    }
                }
            }
        }

        // Also check root PHP files
        $rootFiles = glob($this->projectRoot . '/*.php');
        $files = array_merge($files, $rootFiles);

        return array_slice($files, 0, 10); // Limit to 10 files for demo
    }

    /**
     * Generate comprehensive analysis report
     */
    private function generateReport()
    {
        $report = "# AI-Powered Code Analysis Report\n\n";
        $report .= "Generated: " . date('Y-m-d H:i:s') . "\n\n";
        
        $totalIssues = 0;
        $highSeverityIssues = 0;
        $modernizationOpportunities = 0;
        
        foreach ($this->analysisResults as $filename => $analysis) {
            if (!$analysis) continue;
            
            $report .= "## File: $filename\n\n";
            
            // Security Issues
            if (isset($analysis['security_issues']) && !empty($analysis['security_issues'])) {
                $report .= "### 🔴 Security Issues\n\n";
                foreach ($analysis['security_issues'] as $issue) {
                    $totalIssues++;
                    if ($issue['severity'] === 'high') {
                        $highSeverityIssues++;
                    }
                    
                    $report .= "- **{$issue['type']}** (Line {$issue['line']}) - Severity: {$issue['severity']}\n";
                    $report .= "  - Description: {$issue['description']}\n";
                    $report .= "  - Fix: {$issue['fix']}\n\n";
                }
            }
            
            // Modernization Opportunities
            if (isset($analysis['modernization_opportunities']) && !empty($analysis['modernization_opportunities'])) {
                $report .= "### 🔄 Modernization Opportunities\n\n";
                foreach ($analysis['modernization_opportunities'] as $opportunity) {
                    $modernizationOpportunities++;
                    
                    $report .= "- **{$opportunity['type']}** (Line {$opportunity['line']})\n";
                    $report .= "  - Description: {$opportunity['description']}\n";
                    $report .= "  - Modern Approach: {$opportunity['modern_approach']}\n\n";
                }
            }
            
            // PHP 8.3 Compatibility
            if (isset($analysis['php8_compatibility']) && !empty($analysis['php8_compatibility'])) {
                $report .= "### ⚡ PHP 8.3 Compatibility\n\n";
                foreach ($analysis['php8_compatibility'] as $issue) {
                    $report .= "- **{$issue['issue']}** (Line {$issue['line']})\n";
                    $report .= "  - Fix: {$issue['fix']}\n\n";
                }
            }
            
            // Code Quality
            if (isset($analysis['code_quality'])) {
                $quality = $analysis['code_quality'];
                $report .= "### 📊 Code Quality\n\n";
                $report .= "- Complexity Score: {$quality['complexity_score']}/10\n";
                $report .= "- Maintainability: {$quality['maintainability']}\n";
                
                if (isset($quality['suggestions'])) {
                    $report .= "- Suggestions:\n";
                    foreach ($quality['suggestions'] as $suggestion) {
                        $report .= "  - $suggestion\n";
                    }
                }
                $report .= "\n";
            }
            
            $report .= "---\n\n";
        }
        
        // Summary
        $report = "# Summary\n\n" .
                 "- Total Files Analyzed: " . count($this->analysisResults) . "\n" .
                 "- Total Security Issues: $totalIssues\n" .
                 "- High Severity Issues: $highSeverityIssues\n" .
                 "- Modernization Opportunities: $modernizationOpportunities\n\n" .
                 $report;
        
        $reportFile = $this->projectRoot . '/Migration_Reports/ai-analysis-report.md';
        file_put_contents($reportFile, $report);
        
        $this->log("Report saved to: $reportFile");
    }

    /**
     * Log a message
     */
    private function log($message)
    {
        $logEntry = "[" . date('Y-m-d H:i:s') . "] $message\n";
        file_put_contents($this->logFile, $logEntry, FILE_APPEND);
        echo $logEntry;
    }
}

// Execute the script
if (php_sapi_name() === 'cli') {
    // Load environment variables
    if (file_exists(__DIR__ . '/../../.env.local')) {
        $lines = file(__DIR__ . '/../../.env.local', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
                list($key, $value) = explode('=', $line, 2);
                $_ENV[trim($key)] = trim($value);
            }
        }
    }
    
    $projectRoot = dirname(dirname(__DIR__));
    
    try {
        $analyzer = new AICodeAnalyzer($projectRoot);
        
        echo "TravianZ1 AI-Powered Code Analyzer\n";
        echo "==================================\n\n";
        
        $analyzer->analyzeProject();
        
        echo "\nAI analysis completed successfully!\n";
        echo "Check Migration_Reports/ai-analysis-report.md for detailed results.\n";
        
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}
?>
