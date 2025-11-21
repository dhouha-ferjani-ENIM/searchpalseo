import re

# Read the generated content
with open('acceptance_tests/client_demo_2025-11-21/green_field/cosmetiques_tunisie_TN/generated_content.html', 'r', encoding='latin-1') as f:
    content = f.read()

# Count semantic clusters (unique topic keywords)
topics = [
    'cosmétiques', 'tunisie', 'beauté', 'produits', 'naturels',
    'huile', 'olive', 'rose', 'argile', 'marque',
    'soins', 'peau', 'tradition', 'qualité', 'innovation',
    'ingrédients', 'bio', 'local', 'savoir-faire', 'conseils'
]

found_topics = []
for topic in topics:
    if re.search(topic, content, re.IGNORECASE):
        found_topics.append(topic)

# Count local targeting keywords
local_keywords = [
    'tunisie', 'tunisien', 'tunisiens', 'tunisienne', 'local', 'locaux', 'locale'
]

local_count = 0
for keyword in local_keywords:
    count = len(re.findall(keyword, content, re.IGNORECASE))
    local_count += count

print(f'Semantic clusters identified: {len(found_topics)}')
cluster_list = ', '.join(found_topics[:15])
print(f'Clusters: {cluster_list}')
print(f'')
print(f'Local keywords detected: {local_count}')
print(f'Keywords: tunisie, tunisien, tunisiens, local, locale')
