file_path = '/home/blehkenzz/Docker/nexabot/resources/views/dashboard/automation/builder.blade.php'

with open(file_path, 'r', encoding='utf-8') as f:
    lines = f.readlines()

for idx, line in enumerate(lines[723:736], start=724):
    print(f"{idx}: {repr(line)}")
