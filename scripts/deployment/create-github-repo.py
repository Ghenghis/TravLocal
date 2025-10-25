#!/usr/bin/env python3
"""
TravianZ1 GitHub Repository Creation Script
Creates and configures the GitHub repository using REST API
"""

import requests
import json
import os
import subprocess
import sys
from datetime import datetime

class GitHubRepoCreator:
    def __init__(self, token):
        self.token = token
        # Try both classic and PAT token formats
        if token.startswith('github_pat_'):
            auth_header = f'Bearer {token}'
        else:
            auth_header = f'token {token}'
            
        self.headers = {
            'Authorization': auth_header,
            'Accept': 'application/vnd.github.v3+json',
            'User-Agent': 'TravianZ1-Setup-Script'
        }
        self.base_url = 'https://api.github.com'
    
    def create_repository(self, name, description, private=False):
        """Create a new GitHub repository"""
        print(f"Creating GitHub repository: {name}")
        
        data = {
            'name': name,
            'description': description,
            'private': private,
            'has_issues': True,
            'has_projects': True,
            'has_wiki': True,
            'auto_init': False,
            'gitignore_template': 'PHP',
            'license_template': 'gpl-3.0'
        }
        
        response = requests.post(
            f'{self.base_url}/user/repos',
            headers=self.headers,
            json=data
        )
        
        if response.status_code == 201:
            repo_data = response.json()
            print(f"✅ Repository created: {repo_data['html_url']}")
            return repo_data
        else:
            print(f"❌ Failed to create repository: {response.status_code}")
            print(response.json())
            return None
    
    def setup_branch_protection(self, owner, repo):
        """Set up branch protection rules"""
        print("Setting up branch protection...")
        
        protection_data = {
            'required_status_checks': {
                'strict': True,
                'contexts': ['ci/tests', 'ci/security-scan']
            },
            'enforce_admins': True,
            'required_pull_request_reviews': {
                'required_approving_review_count': 1,
                'dismiss_stale_reviews': True,
                'require_code_owner_reviews': True
            },
            'restrictions': None
        }
        
        response = requests.put(
            f'{self.base_url}/repos/{owner}/{repo}/branches/main/protection',
            headers=self.headers,
            json=protection_data
        )
        
        if response.status_code == 200:
            print("✅ Branch protection configured")
        else:
            print(f"⚠️ Could not configure branch protection: {response.status_code}")
    
    def enable_security_features(self, owner, repo):
        """Enable security features"""
        print("Enabling security features...")
        
        # Enable vulnerability alerts
        response = requests.put(
            f'{self.base_url}/repos/{owner}/{repo}/vulnerability-alerts',
            headers=self.headers
        )
        
        if response.status_code == 204:
            print("✅ Vulnerability alerts enabled")
        
        # Enable automated security fixes
        response = requests.put(
            f'{self.base_url}/repos/{owner}/{repo}/automated-security-fixes',
            headers=self.headers
        )
        
        if response.status_code == 204:
            print("✅ Automated security fixes enabled")

def setup_git_repository():
    """Initialize and configure local git repository"""
    print("Setting up local Git repository...")
    
    # Initialize git
    subprocess.run(['git', 'init'], check=True)
    
    # Configure git user
    subprocess.run(['git', 'config', 'user.name', 'TravianZ1 Developer'], check=True)
    subprocess.run(['git', 'config', 'user.email', 'developer@travianz1.com'], check=True)
    
    # Create CODEOWNERS file
    os.makedirs('.github', exist_ok=True)
    with open('.github/CODEOWNERS', 'w') as f:
        f.write("""# TravianZ1 Code Owners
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
""")
    
    # Add all files
    subprocess.run(['git', 'add', '.'], check=True)
    
    # Initial commit
    commit_message = """Initial commit: TravianZ1 Enterprise 2025 Migration

- Complete enterprise directory structure
- Docker containerization with PHP 8.3 and MariaDB 11
- Comprehensive security framework
- Automated testing and CI/CD pipeline
- Migration tools and documentation
- Modern PHP compatibility fixes"""
    
    subprocess.run(['git', 'commit', '-m', commit_message], check=True)
    
    print("✅ Local Git repository configured")

def main():
    # GitHub token from environment or .env.local
    token = os.getenv('GITHUB_TOKEN')
    
    if not token:
        # Try to read from .github_token file (created by test script)
        try:
            with open('.github_token', 'r') as f:
                token = f.read().strip()
        except FileNotFoundError:
            # Try to read from .env.local
            try:
                with open('.env.local', 'r') as f:
                    for line in f:
                        if line.startswith('GITHUB_TOKEN='):
                            token = line.split('=', 1)[1].strip()
                            break
            except FileNotFoundError:
                pass
    
    if not token:
        print("❌ GitHub token not found. Set GITHUB_TOKEN environment variable or add to .env.local")
        sys.exit(1)
    
    print("🚀 TravianZ1 GitHub Repository Setup")
    print("=" * 40)
    
    # Setup local git repository
    setup_git_repository()
    
    # Create GitHub repository
    creator = GitHubRepoCreator(token)
    
    repo_data = creator.create_repository(
        name='TravianZ1-Enterprise-2025',
        description='Enterprise-grade TravianZ browser game - 2025 migration with PHP 8.3, Docker, and modern security',
        private=False
    )
    
    if not repo_data:
        sys.exit(1)
    
    # Get repository info
    owner = repo_data['owner']['login']
    repo_name = repo_data['name']
    clone_url = repo_data['clone_url']
    
    # Add remote and push
    print("Pushing to GitHub...")
    subprocess.run(['git', 'remote', 'add', 'origin', clone_url], check=True)
    subprocess.run(['git', 'branch', '-M', 'main'], check=True)
    subprocess.run(['git', 'push', '-u', 'origin', 'main'], check=True)
    
    # Configure repository settings
    creator.setup_branch_protection(owner, repo_name)
    creator.enable_security_features(owner, repo_name)
    
    print("\n✅ GitHub repository setup completed successfully!")
    print(f"🔗 Repository URL: {repo_data['html_url']}")
    print("\n📋 Next steps:")
    print("  1. Configure GitHub Actions workflows")
    print("  2. Set up deployment environments")
    print("  3. Add team members and collaborators")
    print("  4. Configure project settings")

if __name__ == '__main__':
    main()
