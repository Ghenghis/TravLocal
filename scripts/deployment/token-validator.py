#!/usr/bin/env python3
"""
GitHub Token Validation Tool
Tests GitHub tokens for authentication and permissions
"""

import requests
import json
import os

def test_github_token(token):
    """Test if a GitHub token is valid and return user info"""
    headers = {
        'Authorization': f'token {token}',
        'Accept': 'application/vnd.github.v3+json',
        'User-Agent': 'TravianZ1-Token-Validator'
    }
    
    try:
        response = requests.get('https://api.github.com/user', headers=headers, timeout=10)
        
        if response.status_code == 200:
            user_data = response.json()
            return True, user_data.get('login', 'Unknown'), user_data.get('name', 'Unknown')
        else:
            return False, response.status_code, response.json().get('message', 'Unknown error')
    
    except Exception as e:
        return False, 'Exception', str(e)

def main():
    """Main function to test GitHub token from environment"""
    print("🔑 GitHub Token Validator")
    print("=" * 30)
    
    # Get token from environment variable
    token = os.getenv('GITHUB_TOKEN')
    
    if not token:
        print("❌ No GITHUB_TOKEN environment variable found")
        print("   Set GITHUB_TOKEN=your_token_here")
        return False
    
    print(f"🧪 Testing token: {token[:20]}...")
    
    success, result1, result2 = test_github_token(token)
    
    if success:
        print(f"✅ Token is VALID")
        print(f"   Username: {result1}")
        print(f"   Name: {result2}")
        return True
    else:
        print(f"❌ Token is INVALID")
        print(f"   Status: {result1}")
        print(f"   Error: {result2}")
        return False

if __name__ == '__main__':
    success = main()
    exit(0 if success else 1)
