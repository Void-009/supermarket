with open(r'resources/views/components/product-card.blade.php') as f:
    for i,l in enumerate(f,1):
        if 'stock' in l.lower():
            print(f'{i}: {l.rstrip()}')
            if i>80: break
