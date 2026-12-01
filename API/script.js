//provide promises


// fetch("https://dummyjson.com/products").then((res)=>{
//   res.json().then((data) =>{
//     console.log(data);
//   })
// })

  // to summarize up
  // fetch("https://dummyjson.com/products").then((res)=>{
  //   return res.json()
  //   }).then((data) => {
  //     console.log(data);
  //   })

  // again summarize up bydefault get method
  // fetch("https://dummyjson.com/products")
  // .then((res)=> res.json())
  // .then((data) => console.log(data))

fetch('https://dummyjson.com/products/add', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    title: 'BMW Pencil',
    categor : 'stationary',
    /* other product data */
  })
})
.then(res => res.json())
.then(console.log)
.catch((err) => {
  console.log("error");
})