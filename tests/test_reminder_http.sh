#!/bin/bash

# Test reminder endpoint with actual HTTP request
# Get CSRF token first

echo "Testing Reminder Endpoint..."
echo "=============================="
echo

# Use transaction ID 1 (from our test above)
TRANSACTION_ID=1

# First, get CSRF token by visiting the login page
echo "Step 1: Getting CSRF token..."
COOKIES_FILE="/tmp/test_cookies.txt"
HEADERS_FILE="/tmp/test_headers.txt"

# Visit login page to get CSRF token and session
curl -s -c "$COOKIES_FILE" -D "$HEADERS_FILE" http://localhost/login > /dev/null

# Extract CSRF token from the HTML
CSRF_TOKEN=$(curl -s -b "$COOKIES_FILE" http://localhost/login | grep -oP 'csrf-token" content="\K[^"]+' | head -1)

echo "CSRF Token: ${CSRF_TOKEN:0:20}..."
echo

# Login first (you'll need valid credentials)
echo "Step 2: Please provide login credentials"
read -p "Email: " EMAIL
read -sp "Password: " PASSWORD
echo
echo

echo "Step 3: Logging in..."
curl -s -X POST \
  -b "$COOKIES_FILE" \
  -c "$COOKIES_FILE" \
  -d "_token=$CSRF_TOKEN" \
  -d "email=$EMAIL" \
  -d "password=$PASSWORD" \
  http://localhost/login > /dev/null

echo "Step 4: Sending reminder request..."
echo

# Send the reminder request
RESPONSE=$(curl -s -X POST \
  -b "$COOKIES_FILE" \
  -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: $CSRF_TOKEN" \
  -H "X-Requested-With: XMLHttpRequest" \
  http://localhost/transactions/$TRANSACTION_ID/send-reminder)

echo "Response:"
echo "$RESPONSE" | jq '.' 2>/dev/null || echo "$RESPONSE"
echo

# Clean up
rm -f "$COOKIES_FILE" "$HEADERS_FILE"

echo "=============================="
echo "Test Complete"
