const URL = "https://cat-fact.herokuapp.com/facts";


//using ASYNC FUNCTION and maybe api can take time to bring data so use await
const getFacts = async() =>{
  console.log("getting data ....");
  let respnse = await fetch(URL);
  console.log(respnse);
}