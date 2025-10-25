# TravianZ1 GitHub Repository Setup Script
# This script creates and configures the GitHub repository for the TravianZ1 project

param(
    [string]$RepoName = "TravianZ1-Enterprise-2025",
    [string]$Description = "Enterprise-grade TravianZ browser game - 2025 migration with PHP 8.3, Docker, and modern security",
    [switch]$Private = $false,
    [string]$GitHubToken = $env:GITHUB_TOKEN
)

# Colors for output
$Red = "`e[31m"
$Green = "`e[32m"
$Yellow = "`e[33m"
$Blue = "`e[34m"
$Reset = "`e[0m"

function Write-Log {
    param([string]$Message, [string]$Color = $Blue)
    Write-Host "${Color}[$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')] $Message${Reset}"
}

function Write-Success {
    param([string]$Message)
    Write-Log $Message $Green
}

function Write-Error {
    param([string]$Message)
    Write-Log "ERROR: $Message" $Red
}

function Write-Warning {
    param([string]$Message)
    Write-Log "WARNING: $Message" $Yellow
}

# Check prerequisites
function Test-Prerequisites {
    Write-Log "Checking prerequisites..."
    
    # Check if git is installed
    if (-not (Get-Command git -ErrorAction SilentlyContinue)) {
        Write-Error "Git is not installed or not in PATH"
        return $false
    }
    
    # Check if GitHub CLI is installed
    if (-not (Get-Command gh -ErrorAction SilentlyContinue)) {
        Write-Warning "GitHub CLI (gh) is not installed. Will use REST API instead."
    }
    
    # Check if GitHub token is available
    if (-not $GitHubToken) {
        Write-Error "GitHub token not found. Set GITHUB_TOKEN environment variable or pass -GitHubToken parameter"
        return $false
    }
    
    Write-Success "Prerequisites check passed"
    return $true
}

# Initialize local git repository
function Initialize-GitRepository {
    Write-Log "Initializing local Git repository..."
    
    # Initialize git if not already done
    if (-not (Test-Path ".git")) {
        git init
        Write-Success "Git repository initialized"
    } else {
        Write-Log "Git repository already exists"
    }
    
    # Configure git user if not set
    $gitUser = git config user.name
    if (-not $gitUser) {
        git config user.name "TravianZ1 Developer"
        git config user.email "developer@travianz1.com"
        Write-Log "Git user configuration set"
    }
    
    # Add all files to git
    git add .
    git commit -m "Initial commit: TravianZ1 Enterprise 2025 Migration
    
- Complete enterprise directory structure
- Docker containerization with PHP 8.3 and MariaDB 11
- Comprehensive security framework
- Automated testing and CI/CD pipeline
- Migration tools and documentation
- Modern PHP compatibility fixes"
    
    Write-Success "Local repository initialized and committed"
}

# Create GitHub repository using REST API
function New-GitHubRepository {
    Write-Log "Creating GitHub repository: $RepoName..."
    
    $headers = @{
        "Authorization" = "token $GitHubToken"
        "Accept" = "application/vnd.github.v3+json"
        "User-Agent" = "TravianZ1-Setup-Script"
    }
    
    $body = @{
        name = $RepoName
        description = $Description
        private = $Private.IsPresent
        has_issues = $true
        has_projects = $true
        has_wiki = $true
        auto_init = $false
        gitignore_template = "PHP"
        license_template = "gpl-3.0"
    } | ConvertTo-Json
    
    try {
        $response = Invoke-RestMethod -Uri "https://api.github.com/user/repos" -Method Post -Headers $headers -Body $body -ContentType "application/json"
        Write-Success "GitHub repository created: $($response.html_url)"
        return $response.clone_url
    }
    catch {
        Write-Error "Failed to create GitHub repository: $($_.Exception.Message)"
        return $null
    }
}

# Configure repository settings
function Set-RepositorySettings {
    param([string]$RepoOwner, [string]$RepoName)
    
    Write-Log "Configuring repository settings..."
    
    $headers = @{
        "Authorization" = "token $GitHubToken"
        "Accept" = "application/vnd.github.v3+json"
        "User-Agent" = "TravianZ1-Setup-Script"
    }
    
    # Enable branch protection for main branch
    $protectionBody = @{
        required_status_checks = @{
            strict = $true
            contexts = @("ci/tests", "ci/security-scan")
        }
        enforce_admins = $true
        required_pull_request_reviews = @{
            required_approving_review_count = 1
            dismiss_stale_reviews = $true
            require_code_owner_reviews = $true
        }
        restrictions = $null
    } | ConvertTo-Json -Depth 3
    
    try {
        Invoke-RestMethod -Uri "https://api.github.com/repos/$RepoOwner/$RepoName/branches/main/protection" -Method Put -Headers $headers -Body $protectionBody -ContentType "application/json"
        Write-Success "Branch protection configured for main branch"
    }
    catch {
        Write-Warning "Could not configure branch protection (repository may need to be pushed first): $($_.Exception.Message)"
    }
    
    # Enable security features
    $securityBody = @{
        enabled = $true
    } | ConvertTo-Json
    
    try {
        # Enable vulnerability alerts
        Invoke-RestMethod -Uri "https://api.github.com/repos/$RepoOwner/$RepoName/vulnerability-alerts" -Method Put -Headers $headers -ContentType "application/json"
        Write-Success "Vulnerability alerts enabled"
        
        # Enable automated security fixes
        Invoke-RestMethod -Uri "https://api.github.com/repos/$RepoOwner/$RepoName/automated-security-fixes" -Method Put -Headers $headers -ContentType "application/json"
        Write-Success "Automated security fixes enabled"
    }
    catch {
        Write-Warning "Could not enable all security features: $($_.Exception.Message)"
    }
}

# Add remote and push to GitHub
function Publish-Repository {
    param([string]$RemoteUrl)
    
    Write-Log "Adding remote origin and pushing to GitHub..."
    
    # Add remote origin
    git remote add origin $RemoteUrl
    
    # Rename default branch to main if needed
    $currentBranch = git branch --show-current
    if ($currentBranch -ne "main") {
        git branch -M main
    }
    
    # Push to GitHub
    git push -u origin main
    
    Write-Success "Repository pushed to GitHub successfully"
}

# Create CODEOWNERS file
function New-CodeOwnersFile {
    Write-Log "Creating CODEOWNERS file..."
    
    $codeOwnersContent = @"
# TravianZ1 Code Owners
# These owners will be requested for review when someone opens a pull request.

# Global owners
* @Ghenghis

# Security-related files
/Security/ @Ghenghis
/.github/ @Ghenghis
/docker/ @Ghenghis
/scripts/ @Ghenghis

# Core game engine
/GameEngine/ @Ghenghis

# Documentation
/docs/ @Ghenghis
*.md @Ghenghis

# Configuration files
*.yml @Ghenghis
*.yaml @Ghenghis
*.json @Ghenghis
.env* @Ghenghis
"@
    
    $codeOwnersPath = ".github/CODEOWNERS"
    New-Item -Path (Split-Path $codeOwnersPath) -ItemType Directory -Force | Out-Null
    Set-Content -Path $codeOwnersPath -Value $codeOwnersContent
    
    Write-Success "CODEOWNERS file created"
}

# Main execution
function Main {
    Write-Host "${Blue}TravianZ1 GitHub Repository Setup${Reset}"
    Write-Host "${Blue}===================================${Reset}"
    Write-Host ""
    
    if (-not (Test-Prerequisites)) {
        exit 1
    }
    
    # Get current directory name as default repo name if not specified
    if (-not $RepoName) {
        $RepoName = Split-Path -Leaf (Get-Location)
    }
    
    Write-Log "Repository Name: $RepoName"
    Write-Log "Description: $Description"
    Write-Log "Private: $($Private.IsPresent)"
    Write-Host ""
    
    # Initialize local repository
    Initialize-GitRepository
    
    # Create CODEOWNERS file
    New-CodeOwnersFile
    
    # Create GitHub repository
    $remoteUrl = New-GitHubRepository
    if (-not $remoteUrl) {
        Write-Error "Failed to create GitHub repository"
        exit 1
    }
    
    # Get repository owner and name from URL
    $repoInfo = $remoteUrl -replace "https://github.com/", "" -replace ".git", ""
    $repoOwner, $repoName = $repoInfo -split "/"
    
    # Configure repository settings
    Set-RepositorySettings -RepoOwner $repoOwner -RepoName $repoName
    
    # Commit CODEOWNERS file
    git add .github/CODEOWNERS
    git commit -m "Add CODEOWNERS file for code review assignments"
    
    # Push to GitHub
    Publish-Repository -RemoteUrl $remoteUrl
    
    Write-Host ""
    Write-Success "GitHub repository setup completed successfully!"
    Write-Host "${Green}Repository URL: https://github.com/$repoOwner/$repoName${Reset}"
    Write-Host ""
    Write-Log "Next steps:"
    Write-Host "  1. Configure GitHub Actions workflows"
    Write-Host "  2. Set up branch protection rules"
    Write-Host "  3. Configure deployment environments"
    Write-Host "  4. Add team members and collaborators"
}

# Execute main function
Main
