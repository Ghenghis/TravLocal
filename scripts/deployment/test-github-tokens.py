#!/usr/bin/env python3
"""
Test GitHub tokens to find a working one
"""

import requests
import json

# Tokens from .env.local
tokens = [
    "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",  # GITHUB_TOKEN (old)
    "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",  # GITHUB_PAT_1 (old)
    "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",   # GITHUB_PAT_2 (old)
    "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"    # GITHUB_PAT_NEW (updated)
]

def test_token(token):
    """Test if a GitHub token is valid"""
    headers = {
        'Authorization': f'token {token}',
        'Accept': 'application/vnd.github.v3+json',
        'User-Agent': 'TravianZ1-Token-Test'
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
    print("🔑 Testing GitHub Tokens")
    print("=" * 40)
    
    working_tokens = []
    
    for i, token in enumerate(tokens, 1):
        token_name = f"Token {i}"
        if i == 1:
            token_name = "GITHUB_TOKEN"
        elif i == 2:
            token_name = "GITHUB_PAT_1"
        elif i == 3:
            token_name = "GITHUB_PAT_2"
        elif i == 4:
            token_name = "GITHUB_PAT_NEW"
        
        print(f"\n🧪 Testing {token_name}...")
        print(f"Token: {token[:20]}...")
        
        success, result1, result2 = test_token(token)
        
        if success:
            print(f"✅ {token_name} is VALID")
            print(f"   Username: {result1}")
            print(f"   Name: {result2}")
            working_tokens.append((token_name, token))
        else:
            print(f"❌ {token_name} is INVALID")
            print(f"   Status: {result1}")
            print(f"   Error: {result2}")
    
    print("\n" + "=" * 40)
    print("📋 SUMMARY")
    print("=" * 40)
    
    if working_tokens:
        print(f"✅ Found {len(working_tokens)} working token(s):")
        for name, token in working_tokens:
            print(f"   - {name}: {token[:20]}...")
        
        # Save the first working token for use
        best_token = working_tokens[0][1]
        with open('.github_token', 'w') as f:
            f.write(best_token)
        print(f"\n💾 Saved working token to .github_token file")
        
        return True
    else:
        print("❌ No working tokens found!")
        print("   Please check token permissions and expiration")
        return False

if __name__ == '__main__':
    success = main()
    exit(0 if success else 1)
