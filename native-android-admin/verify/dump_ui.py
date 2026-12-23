import re
import sys

path = sys.argv[1]
text = open(path, encoding="utf-8").read()
print("len", len(text))
for match in re.finditer(r'text="([^"]*)"[^>]*bounds="\[(\d+),(\d+)\]\[(\d+),(\d+)\]"', text):
    if match.group(1):
        print(match.group(1), match.group(2), match.group(3), match.group(4), match.group(5))
print("--- content-desc ---")
for match in re.finditer(r'content-desc="([^"]+)"[^>]*bounds="\[(\d+),(\d+)\]\[(\d+),(\d+)\]"', text):
    print(match.group(1), match.group(2), match.group(3), match.group(4), match.group(5))
