with open(r'resources/views/shop/show.blade.php') as f:
    for i,l in enumerate(f,1):
        if 'stock' in l.lower() or 'available' in l.lower():
            print(f'{i}: {l.rstrip()}')
            if i>190: break
