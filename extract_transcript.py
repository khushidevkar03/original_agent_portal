import json

path = r'C:\Users\MM\.gemini\antigravity\brain\5c274dec-8936-42ad-a36b-975b3aff3ff8\.system_generated\logs\transcript_full.jsonl'

found_writes = []
with open(path, 'r', encoding='utf-8') as f:
    for line_no, line in enumerate(f):
        if 'client-rm-analytics.phtml' in line:
            try:
                data = json.loads(line)
                # check tool calls
                tool_calls = data.get('tool_calls', [])
                for tc in tool_calls:
                    fn = tc.get('function', {})
                    name = fn.get('name')
                    args = fn.get('arguments', {})
                    if 'write_file' in name or 'edit_file' in name:
                        found_writes.append((line_no, name, args))
                    elif 'read_file' in name:
                        found_writes.append((line_no, name, args))
            except Exception as e:
                pass

print(f"Total entries: {len(found_writes)}")
for item in found_writes[-15:]:
    print(item[0], item[1], item[2].get('Path'), item[2].get('StartLine'), item[2].get('EndLine'))

